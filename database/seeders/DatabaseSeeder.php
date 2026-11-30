<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\SaleService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(InventoryService $inventory, SaleService $sales): void
    {
        // El inventario inicial se registra hace 10 días; las ventas, en la última semana.
        $realNow = Carbon::now();
        Carbon::setTestNow($realNow->copy()->subDays(10)->setTime(8, 0));

        $admin = User::factory()->create([
            'name' => 'Administrador Demo',
            'email' => 'admin@fluxora.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $seller = User::factory()->create([
            'name' => 'Vendedor Demo',
            'email' => 'vendedor@fluxora.test',
            'password' => 'password',
            'role' => 'vendedor',
        ]);

        $main = Warehouse::create(['name' => 'Bodega Principal', 'location' => 'Zona industrial']);
        $centro = Warehouse::create(['name' => 'Tienda Centro', 'location' => 'Calle 19 #5-20']);
        $norte = Warehouse::create(['name' => 'Tienda Norte', 'location' => 'Av. 19 #120-45']);

        $catalog = [
            'Bebidas' => [
                ['Agua sin gas 600 ml', 1200, 2000], ['Gaseosa cola 1.5 L', 3800, 5500],
                ['Jugo de naranja 1 L', 4200, 6200], ['Café molido 500 g', 11000, 16500],
            ],
            'Snacks' => [
                ['Papas fritas 110 g', 2600, 4000], ['Galletas de chocolate', 2100, 3300],
                ['Maní salado 200 g', 3500, 5200], ['Barra de cereal', 1300, 2200],
            ],
            'Aseo' => [
                ['Jabón líquido 1 L', 6500, 9800], ['Detergente en polvo 2 kg', 14500, 21000],
                ['Papel higiénico x12', 15800, 23500], ['Desinfectante 1 L', 5200, 7900],
            ],
            'Papelería' => [
                ['Cuaderno 100 hojas', 3900, 6500], ['Esfero negro x3', 2400, 4200],
                ['Resma papel carta', 15500, 22900], ['Marcador borrable', 2900, 4700],
            ],
            'Tecnología' => [
                ['Mouse inalámbrico', 28000, 45000], ['Cable USB-C 1 m', 9500, 17900],
                ['Audífonos con micrófono', 32000, 54900], ['Memoria USB 64 GB', 21000, 34900],
            ],
        ];

        $index = 1;
        foreach ($catalog as $categoryName => $items) {
            $category = Category::create(['name' => $categoryName]);

            foreach ($items as [$name, $cost, $price]) {
                $product = Product::create([
                    'sku' => sprintf('%s-%03d', strtoupper(substr($categoryName, 0, 3)), $index++),
                    'name' => $name,
                    'description' => "{$name} — producto de demostración.",
                    'category_id' => $category->id,
                    'cost' => $cost,
                    'price' => $price,
                    'min_stock' => 10,
                ]);

                // Stock inicial en la bodega principal y reparto a las tiendas.
                $initial = random_int(25, 120);
                $inventory->entry($product, $main->id, $initial, $admin, 'Inventario inicial');
                $inventory->transfer($product, $main->id, $centro->id, (int) floor($initial * 0.3), $admin, 'Surtido inicial');
                $inventory->transfer($product, $main->id, $norte->id, (int) floor($initial * 0.2), $admin, 'Surtido inicial');
            }
        }

        // Algunos productos con stock bajo para ver las alertas del panel.
        foreach (Product::inRandomOrder()->take(3)->get() as $product) {
            foreach ($product->stocks as $stock) {
                if ($stock->quantity > 2) {
                    $inventory->exit($product, $stock->warehouse_id, $stock->quantity - 2, $admin, 'Ajuste por inventario físico');
                }
            }
        }

        // Ventas de ejemplo repartidas en los últimos 7 días (para que la gráfica del panel tenga datos).
        foreach (range(6, 0) as $daysAgo) {
            $times = collect(range(1, random_int(2, 5)))
                ->map(fn () => $daysAgo === 0
                    // Hoy: siempre entre la medianoche y la hora actual, sin importar a qué hora se siembre.
                    ? $realNow->copy()->startOfDay()->addMinutes(random_int(0, max(0, (int) $realNow->copy()->startOfDay()->diffInMinutes($realNow) - 1)))
                    : $realNow->copy()->subDays($daysAgo)->setTime(random_int(9, 19), random_int(0, 59)))
                ->sort();

            foreach ($times as $i => $time) {
                Carbon::setTestNow($time);
                $warehouse = $i % 2 ? $centro : $norte;
                $available = Product::whereHas('stocks', fn ($q) => $q->where('warehouse_id', $warehouse->id)->where('quantity', '>=', 3))
                    ->inRandomOrder()->take(random_int(1, 3))->get();

                if ($available->isEmpty()) {
                    continue;
                }

                $sales->create(
                    $warehouse->id,
                    $available->map(fn ($p) => ['product_id' => $p->id, 'quantity' => random_int(1, 3)])->all(),
                    $seller,
                    fake('es_ES')->firstName().' '.fake('es_ES')->lastName(),
                    fake()->randomElement(['efectivo', 'tarjeta', 'transferencia']),
                );
            }
        }

        Carbon::setTestNow();
    }
}
