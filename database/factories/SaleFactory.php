<?php

namespace Database\Factories;

use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $soldAt = fake()->dateTimeBetween('-3 months');

        return [
            'invoice_no' => 'INV-'.$soldAt->format('Y').'-'.fake()->unique()->numerify('#####'),
            'reference' => 'POS-'.$soldAt->format('Ymd').'-'.fake()->unique()->numerify('#####'),
            'customer_name' => fake()->optional()->name(),
            'customer_phone' => fake()->optional()->numerify('09#########'),
            'remarks' => fake()->optional()->sentence(),
            'total_amount' => 0,
            'sold_at' => $soldAt,
        ];
    }
}
