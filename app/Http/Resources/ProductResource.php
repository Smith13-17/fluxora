<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $total = (int) ($this->stocks_sum_quantity ?? $this->whenLoaded('stocks', fn () => $this->stocks->sum('quantity'), 0));

        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'description' => $this->description,
            'price' => (float) $this->price,
            'cost' => (float) $this->cost,
            'min_stock' => $this->min_stock,
            'active' => $this->active,
            'category' => $this->whenLoaded('category', fn () => ['id' => $this->category->id, 'name' => $this->category->name]),
            'stocks' => $this->whenLoaded('stocks', fn () => $this->stocks->map(fn ($s) => [
                'warehouse_id' => $s->warehouse_id,
                'warehouse' => $s->warehouse?->name,
                'quantity' => $s->quantity,
            ])),
            'total_stock' => $total,
            'low_stock' => $this->active && $total <= $this->min_stock,
        ];
    }
}
