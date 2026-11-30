<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Centraliza los cambios de stock. Todo cambio queda registrado
 * como un movimiento y se ejecuta dentro de una transacción con
 * bloqueo de filas para evitar inconsistencias por concurrencia.
 */
class InventoryService
{
    public function entry(Product $product, int $warehouseId, int $quantity, ?User $user = null, ?string $note = null): InventoryMovement
    {
        return DB::transaction(function () use ($product, $warehouseId, $quantity, $user, $note) {
            $this->increase($product->id, $warehouseId, $quantity);

            return $this->record($product->id, 'entrada', null, $warehouseId, $quantity, $user, $note);
        });
    }

    public function exit(Product $product, int $warehouseId, int $quantity, ?User $user = null, ?string $note = null): InventoryMovement
    {
        return DB::transaction(function () use ($product, $warehouseId, $quantity, $user, $note) {
            $this->decrease($product, $warehouseId, $quantity);

            return $this->record($product->id, 'salida', $warehouseId, null, $quantity, $user, $note);
        });
    }

    public function transfer(Product $product, int $fromWarehouseId, int $toWarehouseId, int $quantity, ?User $user = null, ?string $note = null): InventoryMovement
    {
        if ($fromWarehouseId === $toWarehouseId) {
            throw ValidationException::withMessages([
                'to_warehouse_id' => 'La bodega de destino debe ser diferente a la de origen.',
            ]);
        }

        return DB::transaction(function () use ($product, $fromWarehouseId, $toWarehouseId, $quantity, $user, $note) {
            $this->decrease($product, $fromWarehouseId, $quantity);
            $this->increase($product->id, $toWarehouseId, $quantity);

            return $this->record($product->id, 'traslado', $fromWarehouseId, $toWarehouseId, $quantity, $user, $note);
        });
    }

    /**
     * Descuenta stock por una venta. Debe llamarse dentro de una transacción.
     */
    public function sell(Product $product, int $warehouseId, int $quantity, ?User $user, string $saleNumber): void
    {
        $this->decrease($product, $warehouseId, $quantity);
        $this->record($product->id, 'venta', $warehouseId, null, $quantity, $user, "Venta {$saleNumber}");
    }

    private function increase(int $productId, int $warehouseId, int $quantity): void
    {
        $stock = Stock::query()
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->first();

        if ($stock) {
            $stock->increment('quantity', $quantity);

            return;
        }

        Stock::create(['product_id' => $productId, 'warehouse_id' => $warehouseId, 'quantity' => $quantity]);
    }

    private function decrease(Product $product, int $warehouseId, int $quantity): void
    {
        $stock = Stock::query()
            ->where('product_id', $product->id)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->first();

        $available = $stock?->quantity ?? 0;

        if ($available < $quantity) {
            throw ValidationException::withMessages([
                'quantity' => "Stock insuficiente de {$product->name}: disponible {$available}, solicitado {$quantity}.",
            ]);
        }

        $stock->decrement('quantity', $quantity);
    }

    private function record(int $productId, string $type, ?int $from, ?int $to, int $quantity, ?User $user, ?string $note): InventoryMovement
    {
        return InventoryMovement::create([
            'product_id' => $productId,
            'type' => $type,
            'from_warehouse_id' => $from,
            'to_warehouse_id' => $to,
            'quantity' => $quantity,
            'note' => $note,
            'user_id' => $user?->id,
        ]);
    }
}
