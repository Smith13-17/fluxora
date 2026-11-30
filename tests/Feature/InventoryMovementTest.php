<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InventoryMovementTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private Warehouse $main;

    private Warehouse $store;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $this->product = Product::factory()->create();
        $this->main = Warehouse::factory()->create();
        $this->store = Warehouse::factory()->create();
    }

    private function stockOf(Warehouse $warehouse): int
    {
        return (int) $this->product->stocks()->where('warehouse_id', $warehouse->id)->value('quantity');
    }

    public function test_entry_increases_stock_and_records_movement(): void
    {
        $this->postJson('/api/movements', [
            'type' => 'entrada', 'product_id' => $this->product->id, 'to_warehouse_id' => $this->main->id, 'quantity' => 40,
        ])->assertCreated()->assertJsonPath('data.type', 'entrada');

        $this->assertSame(40, $this->stockOf($this->main));
        $this->assertDatabaseHas('inventory_movements', ['product_id' => $this->product->id, 'type' => 'entrada', 'quantity' => 40]);
    }

    public function test_transfer_moves_stock_between_warehouses(): void
    {
        $this->postJson('/api/movements', ['type' => 'entrada', 'product_id' => $this->product->id, 'to_warehouse_id' => $this->main->id, 'quantity' => 30]);

        $this->postJson('/api/movements', [
            'type' => 'traslado',
            'product_id' => $this->product->id,
            'from_warehouse_id' => $this->main->id,
            'to_warehouse_id' => $this->store->id,
            'quantity' => 12,
        ])->assertCreated();

        $this->assertSame(18, $this->stockOf($this->main));
        $this->assertSame(12, $this->stockOf($this->store));
    }

    public function test_cannot_take_out_more_than_available(): void
    {
        $this->postJson('/api/movements', ['type' => 'entrada', 'product_id' => $this->product->id, 'to_warehouse_id' => $this->main->id, 'quantity' => 5]);

        $this->postJson('/api/movements', [
            'type' => 'salida', 'product_id' => $this->product->id, 'from_warehouse_id' => $this->main->id, 'quantity' => 6,
        ])->assertUnprocessable()->assertJsonValidationErrors('quantity');

        $this->assertSame(5, $this->stockOf($this->main));
    }

    public function test_transfer_to_the_same_warehouse_is_rejected(): void
    {
        $this->postJson('/api/movements', ['type' => 'entrada', 'product_id' => $this->product->id, 'to_warehouse_id' => $this->main->id, 'quantity' => 5]);

        $this->postJson('/api/movements', [
            'type' => 'traslado', 'product_id' => $this->product->id,
            'from_warehouse_id' => $this->main->id, 'to_warehouse_id' => $this->main->id, 'quantity' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors('to_warehouse_id');
    }

    public function test_sellers_cannot_register_manual_movements(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'vendedor']));

        $this->postJson('/api/movements', [
            'type' => 'entrada', 'product_id' => $this->product->id, 'to_warehouse_id' => $this->main->id, 'quantity' => 5,
        ])->assertForbidden();
    }
}
