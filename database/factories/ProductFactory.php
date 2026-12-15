<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventory_code' => 'SKU-'.fake()->unique()->numerify('#####'),
            'name' => ucfirst(fake()->words(3, true)),
            'unit' => fake()->randomElement(['Can', 'Bottle', 'Box', 'Pack']),
            'unit_price' => fake()->numberBetween(500, 5000),
        ];
    }
}
