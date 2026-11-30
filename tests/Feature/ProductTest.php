<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_product(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $category = Category::factory()->create();

        $this->postJson('/api/products', [
            'sku' => 'BEB-100',
            'name' => 'Agua 600 ml',
            'category_id' => $category->id,
            'price' => 2000,
            'cost' => 1200,
            'min_stock' => 10,
        ])->assertCreated()->assertJsonPath('data.sku', 'BEB-100');

        $this->assertDatabaseHas('products', ['sku' => 'BEB-100']);
    }

    public function test_seller_cannot_create_products(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'vendedor']));

        $this->postJson('/api/products', [
            'sku' => 'X-1', 'name' => 'X', 'category_id' => Category::factory()->create()->id, 'price' => 100,
        ])->assertForbidden();
    }

    public function test_sku_must_be_unique(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $existing = Product::factory()->create();

        $this->postJson('/api/products', [
            'sku' => $existing->sku, 'name' => 'Otro', 'category_id' => $existing->category_id, 'price' => 100,
        ])->assertUnprocessable()->assertJsonValidationErrors('sku');
    }

    public function test_listing_can_filter_low_stock_products(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);
        $warehouse = Warehouse::factory()->create();
        $inventory = app(InventoryService::class);

        $ok = Product::factory()->create(['min_stock' => 5]);
        $low = Product::factory()->create(['min_stock' => 5]);
        $inventory->entry($ok, $warehouse->id, 50, $admin);
        $inventory->entry($low, $warehouse->id, 3, $admin);

        $this->getJson('/api/products?low_stock=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $low->id)
            ->assertJsonPath('data.0.low_stock', true);
    }

    public function test_product_with_history_is_deactivated_instead_of_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);
        $product = Product::factory()->create();
        app(InventoryService::class)->entry($product, Warehouse::factory()->create()->id, 5, $admin);

        $this->deleteJson("/api/products/{$product->id}")->assertOk();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'active' => false]);
    }
}
