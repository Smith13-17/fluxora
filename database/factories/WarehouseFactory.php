<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class WarehouseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Bodega '.fake()->unique()->numberBetween(1, 9999),
            'location' => fake()->streetAddress(),
        ];
    }
}
