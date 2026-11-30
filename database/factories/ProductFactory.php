<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        $cost = fake()->numberBetween(1000, 50000);

        return [
            'sku' => strtoupper(fake()->unique()->bothify('SKU-####-??')),
            'name' => ucfirst(fake()->words(2, true)),
            'description' => fake()->sentence(),
            'category_id' => Category::factory(),
            'cost' => $cost,
            'price' => round($cost * 1.35, -2),
            'min_stock' => 5,
            'active' => true,
        ];
    }
}
