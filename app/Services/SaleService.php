<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(private InventoryService $inventory) {}

    /**
     * Registra una venta: valida stock, calcula el total con los precios
     * actuales, descuenta inventario y guarda el detalle. Si algo falla,
     * la transacción revierte todo.
     *
     * @param  array<int, array{product_id:int, quantity:int}>  $items
     */
    public function create(int $warehouseId, array $items, ?User $user, ?string $customerName = null, string $paymentMethod = 'efectivo'): Sale
    {
        // Agrupa líneas repetidas del mismo producto.
        $quantities = collect($items)
            ->groupBy('product_id')
            ->map(fn ($lines) => (int) $lines->sum('quantity'));

        return DB::transaction(function () use ($warehouseId, $quantities, $user, $customerName, $paymentMethod) {
            $products = Product::whereIn('id', $quantities->keys())->get()->keyBy('id');

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);
                if (! $product || ! $product->active) {
                    throw ValidationException::withMessages(['items' => "El producto {$productId} no está disponible para la venta."]);
                }
            }

            $sale = Sale::create([
                'number' => 'TMP-'.Str::uuid(),
                'warehouse_id' => $warehouseId,
                'user_id' => $user?->id,
                'customer_name' => $customerName,
                'payment_method' => $paymentMethod,
                'total' => 0,
            ]);
            $sale->update(['number' => sprintf('V-%06d', $sale->id)]);

            $total = 0;
            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);
                $subtotal = round((float) $product->price * $quantity, 2);
                $total += $subtotal;

                $sale->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $product->price,
                    'subtotal' => $subtotal,
                ]);

                $this->inventory->sell($product, $warehouseId, $quantity, $user, $sale->number);
            }

            $sale->update(['total' => $total]);

            return $sale->load('items.product', 'warehouse', 'user');
        });
    }
}
