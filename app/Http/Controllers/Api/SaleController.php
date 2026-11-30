<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaleRequest;
use App\Http\Resources\SaleResource;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SaleController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = $request->string('search')->toString();

        $sales = Sale::query()
            ->with(['warehouse', 'user'])
            ->withCount('items')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('number', 'like', "%{$search}%")
                ->orWhere('customer_name', 'like', "%{$search}%")))
            ->latest('id')
            ->paginate($request->integer('per_page', 15));

        return SaleResource::collection($sales);
    }

    public function show(Sale $sale): SaleResource
    {
        return new SaleResource($sale->load(['items.product', 'warehouse', 'user']));
    }

    public function store(SaleRequest $request, SaleService $sales): JsonResponse
    {
        $data = $request->validated();

        $sale = $sales->create(
            (int) $data['warehouse_id'],
            $data['items'],
            $request->user(),
            $data['customer_name'] ?? null,
            $data['payment_method'],
        );

        return (new SaleResource($sale))->response()->setStatusCode(201);
    }
}
