<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Categorías y bodegas: catálogos simples usados por los formularios. */
class CatalogController extends Controller
{
    public function categories(): JsonResponse
    {
        return response()->json(Category::withCount('products')->orderBy('name')->get());
    }

    public function storeCategory(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:categories,name'],
        ]);

        return response()->json(Category::create($data), 201);
    }

    public function warehouses(): JsonResponse
    {
        return response()->json(Warehouse::orderBy('name')->get());
    }

    public function storeWarehouse(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:warehouses,name'],
            'location' => ['nullable', 'string', 'max:120'],
        ]);

        return response()->json(Warehouse::create($data), 201);
    }
}
