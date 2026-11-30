<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_returns_kpis_with_demo_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs(User::where('email', 'admin@fluxora.test')->first());

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('products', 20)
            ->assertJsonCount(7, 'sales_last_7_days')
            ->assertJsonStructure([
                'units_in_stock', 'inventory_value', 'sales_today' => ['count', 'total'],
                'low_stock', 'recent_movements',
            ]);
    }
}
