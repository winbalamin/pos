<?php

namespace Database\Factories;

use App\Enums\TransactionType;
use App\Models\Product;
use App\Models\ProductBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductBatch>
 */
class ProductBatchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $mfgDate = fake()->dateTimeBetween('-4 months', 'now');
        $quantity = fake()->numberBetween(10, 100);

        return [
            'product_id' => Product::factory(),
            'batch_no' => 'B-'.fake()->unique()->numerify('#####'),
            'mfg_date' => $mfgDate->format('Y-m-d'),
            'exp_date' => fake()->dateTimeBetween('+3 months', '+24 months')->format('Y-m-d'),
            'initial_qty' => $quantity,
            'current_balance' => $quantity,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (ProductBatch $batch): void {
            $batch->transactions()->create([
                'transaction_type' => TransactionType::In,
                'quantity' => $batch->initial_qty,
                'transaction_date' => now(),
                'remarks' => 'Opening stock',
            ]);
        });
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'mfg_date' => now()->subYear()->toDateString(),
            'exp_date' => now()->subDay()->toDateString(),
        ]);
    }

    public function expiringSoon(): static
    {
        return $this->state(fn (): array => [
            'mfg_date' => now()->subMonths(6)->toDateString(),
            'exp_date' => now()->addDays(10)->toDateString(),
        ]);
    }
}
