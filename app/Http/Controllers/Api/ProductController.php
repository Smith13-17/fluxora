<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $products = Product::query()
            ->with(['category', 'stocks.warehouse'])
            ->withSum('stocks', 'quantity')
            ->search($request->string('search')->toString())
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->boolean('low_stock'), fn ($q) => $q->lowStock())
            ->when($request->boolean('only_active'), fn ($q) => $q->where('active', true))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 15));

        return ProductResource::collection($products);
    }

    public function show(Product $product): ProductResource
    {
        return new ProductResource(
            $product->load(['category', 'stocks.warehouse'])->loadSum('stocks', 'quantity')
        );
    }

    public function store(ProductRequest $request): JsonResponse
    {
        $product = Product::create($request->validated());

        return (new ProductResource($product->load('category')))
            ->response()
            ->setStatusCode(201);
    }

    public function update(ProductRequest $request, Product $product): ProductResource
    {
        $product->update($request->validated());

        return new ProductResource(
            $product->load(['category', 'stocks.warehouse'])->loadSum('stocks', 'quantity')
        );
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        // Si ya tiene historial, se desactiva en lugar de borrarse.
        if ($product->movements()->exists()) {
            $product->update(['active' => false]);

            return response()->json(['message' => 'El producto tiene historial; se desactivó en lugar de eliminarse.']);
        }

        $product->delete();

        return response()->json(['message' => 'Producto eliminado.']);
    }
}
