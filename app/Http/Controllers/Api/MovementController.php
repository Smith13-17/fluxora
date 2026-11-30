<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MovementRequest;
use App\Http\Resources\MovementResource;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MovementController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $movements = InventoryMovement::query()
            ->with(['product', 'fromWarehouse', 'toWarehouse', 'user'])
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')->toString()))
            ->when($request->filled('product_id'), fn ($q) => $q->where('product_id', $request->integer('product_id')))
            ->latest('id')
            ->paginate($request->integer('per_page', 20));

        return MovementResource::collection($movements);
    }

    public function store(MovementRequest $request, InventoryService $inventory): JsonResponse
    {
        $data = $request->validated();
        $product = Product::findOrFail($data['product_id']);
        $user = $request->user();
        $note = $data['note'] ?? null;

        $movement = match ($data['type']) {
            'entrada' => $inventory->entry($product, (int) $data['to_warehouse_id'], (int) $data['quantity'], $user, $note),
            'salida' => $inventory->exit($product, (int) $data['from_warehouse_id'], (int) $data['quantity'], $user, $note),
            'traslado' => $inventory->transfer(
                $product,
                (int) $data['from_warehouse_id'],
                (int) $data['to_warehouse_id'],
                (int) $data['quantity'],
                $user,
                $note,
            ),
        };

        return (new MovementResource($movement->load(['product', 'fromWarehouse', 'toWarehouse', 'user'])))
            ->response()
            ->setStatusCode(201);
    }
}
