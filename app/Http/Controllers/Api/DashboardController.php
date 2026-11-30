<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MovementResource;
use App\Http\Resources\ProductResource;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Stock;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $today = now()->startOfDay();

        $inventoryValue = (float) Stock::query()
            ->join('products', 'products.id', '=', 'stocks.product_id')
            ->sum(DB::raw('stocks.quantity * products.cost'));

        $salesByDay = Sale::query()
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->get(['total', 'created_at'])
            ->groupBy(fn ($sale) => $sale->created_at->toDateString())
            ->map(fn ($group) => round($group->sum('total'), 2));

        $last7 = collect(range(6, 0))->map(function (int $daysAgo) use ($salesByDay) {
            $date = now()->subDays($daysAgo)->toDateString();

            return ['date' => $date, 'total' => (float) ($salesByDay[$date] ?? 0)];
        });

        return response()->json([
            'products' => Product::where('active', true)->count(),
            'units_in_stock' => (int) Stock::sum('quantity'),
            'inventory_value' => round($inventoryValue, 2),
            'sales_today' => [
                'count' => Sale::where('created_at', '>=', $today)->count(),
                'total' => (float) Sale::where('created_at', '>=', $today)->sum('total'),
            ],
            'sales_last_7_days' => $last7,
            'low_stock' => ProductResource::collection(
                Product::lowStock()->with('category')->orderBy('name')->take(10)->get()
            ),
            'recent_movements' => MovementResource::collection(
                InventoryMovement::with(['product', 'fromWarehouse', 'toWarehouse', 'user'])->latest('id')->take(8)->get()
            ),
        ]);
    }
}
