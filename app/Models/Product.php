<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = ['sku', 'name', 'description', 'category_id', 'price', 'cost', 'min_stock', 'active'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'cost' => 'decimal:2',
            'min_stock' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    /** Stock total sumando todas las bodegas. */
    public function totalStock(): int
    {
        return (int) ($this->stocks_sum_quantity ?? $this->stocks()->sum('quantity'));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q
            ->where('name', 'like', "%{$term}%")
            ->orWhere('sku', 'like', "%{$term}%"));
    }

    /** Productos activos cuyo stock total está en o por debajo del mínimo. */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('active', true)
            ->withSum('stocks', 'quantity')
            ->whereRaw('COALESCE((select sum(quantity) from stocks where stocks.product_id = products.id), 0) <= products.min_stock');
    }
}
