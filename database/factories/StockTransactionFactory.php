<?php

namespace Database\Factories;

use App\Enums\TransactionType;
use App\Models\ProductBatch;
use App\Models\StockTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockTransaction>
 */
class StockTransactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'batch_id' => ProductBatch::factory(),
            'transaction_type' => TransactionType::In,
            'quantity' => fake()->numberBetween(1, 20),
            'reference' => null,
            'transaction_date' => now(),
            'remarks' => fake()->optional()->sentence(),
        ];
    }
}
