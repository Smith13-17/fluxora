<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use RefreshDatabase;

    private Warehouse $store;

    private Product $water;

    private Product $chips;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->store = Warehouse::factory()->create();
        $this->water = Product::factory()->create(['price' => 2000]);
        $this->chips = Product::factory()->create(['price' => 4000]);

        $inventory = app(InventoryService::class);
        $inventory->entry($this->water, $this->store->id, 10, $admin);
        $inventory->entry($this->chips, $this->store->id, 3, $admin);

        Sanctum::actingAs(User::factory()->create(['role' => 'vendedor']));
    }

    public function test_sale_discounts_stock_and_calculates_total(): void
    {
        $this->postJson('/api/sales', [
            'warehouse_id' => $this->store->id,
            'payment_method' => 'efectivo',
            'customer_name' => 'Cliente de prueba',
            'items' => [
                ['product_id' => $this->water->id, 'quantity' => 3],
                ['product_id' => $this->chips->id, 'quantity' => 2],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.total', 14000)
            ->assertJsonPath('data.number', 'V-000001');

        $this->assertSame(7, (int) $this->water->stocks()->value('quantity'));
        $this->assertSame(1, (int) $this->chips->stocks()->value('quantity'));
        $this->assertDatabaseHas('inventory_movements', ['product_id' => $this->water->id, 'type' => 'venta', 'quantity' => 3]);
    }

    public function test_repeated_lines_of_the_same_product_are_grouped(): void
    {
        $this->postJson('/api/sales', [
            'warehouse_id' => $this->store->id,
            'payment_method' => 'tarjeta',
            'items' => [
                ['product_id' => $this->water->id, 'quantity' => 1],
                ['product_id' => $this->water->id, 'quantity' => 2],
            ],
        ])->assertCreated()->assertJsonPath('data.total', 6000);

        $this->assertSame(7, (int) $this->water->stocks()->value('quantity'));
    }

    public function test_sale_is_rolled_back_when_stock_is_insufficient(): void
    {
        $this->postJson('/api/sales', [
            'warehouse_id' => $this->store->id,
            'payment_method' => 'efectivo',
            'items' => [
                ['product_id' => $this->water->id, 'quantity' => 2],
                ['product_id' => $this->chips->id, 'quantity' => 5],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('quantity');

        // Nada cambió: ni stock, ni ventas, ni movimientos de venta.
        $this->assertSame(10, (int) $this->water->stocks()->value('quantity'));
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseMissing('inventory_movements', ['type' => 'venta']);
    }

    public function test_inactive_products_cannot_be_sold(): void
    {
        $this->water->update(['active' => false]);

        $this->postJson('/api/sales', [
            'warehouse_id' => $this->store->id,
            'payment_method' => 'efectivo',
            'items' => [['product_id' => $this->water->id, 'quantity' => 1]],
        ])->assertUnprocessable();
    }
}
