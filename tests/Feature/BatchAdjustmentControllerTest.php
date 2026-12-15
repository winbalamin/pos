<?php

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Models\ProductBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class BatchAdjustmentControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_positive_adjustment_increases_balance_and_logs_an_adjustment_transaction(): void
    {
        $this->travelTo('2026-12-15 11:00:00');
        $user = User::factory()->create();
        $batch = ProductBatch::factory()->create(['batch_no' => 'OCT-2026', 'initial_qty' => 10, 'current_balance' => 10]);

        $response = $this->actingAs($user)->post(route('batches.adjustments.store', $batch), [
            'quantity' => '3',
            'remarks' => 'Found extra cans during count',
        ]);

        $response->assertRedirect(route('batches.show', $batch));
        $response->assertSessionHas('success', 'Stock adjusted by +3.');
        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'current_balance' => '13.00']);
        $this->assertDatabaseHas('stock_transactions', [
            'batch_id' => $batch->id,
            'transaction_type' => TransactionType::Adjustment->value,
            'quantity' => '3.00',
            'reference' => null,
            'transaction_date' => '2026-12-15 11:00:00',
            'remarks' => 'Found extra cans during count',
        ]);
    }

    public function test_negative_adjustment_reduces_balance(): void
    {
        $user = User::factory()->create();
        $batch = ProductBatch::factory()->create(['initial_qty' => 10, 'current_balance' => 10]);

        $response = $this->actingAs($user)->post(route('batches.adjustments.store', $batch), [
            'quantity' => '-4',
            'remarks' => 'Damaged in storage',
        ]);

        $response->assertRedirect(route('batches.show', $batch));
        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'current_balance' => '6.00']);
        $this->assertDatabaseHas('stock_transactions', [
            'batch_id' => $batch->id,
            'transaction_type' => TransactionType::Adjustment->value,
            'quantity' => '-4.00',
            'remarks' => 'Damaged in storage',
        ]);
    }

    public function test_adjustment_cannot_make_balance_negative(): void
    {
        $user = User::factory()->create();
        $batch = ProductBatch::factory()->create(['batch_no' => 'OCT-2026', 'initial_qty' => 10, 'current_balance' => 10]);

        $response = $this->actingAs($user)
            ->from(route('batches.show', $batch))
            ->post(route('batches.adjustments.store', $batch), [
                'quantity' => '-11',
                'remarks' => 'Too many damaged',
            ]);

        $response->assertRedirect(route('batches.show', $batch));
        $response->assertSessionHasErrors([
            'quantity' => 'Adjustment of -11 would make the balance of batch OCT-2026 negative (current balance 10).',
        ]);
        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'current_balance' => '10.00']);
        $this->assertDatabaseCount('stock_transactions', 1);
    }

    public function test_adjustment_rejects_zero_quantity(): void
    {
        $user = User::factory()->create();
        $batch = ProductBatch::factory()->create(['initial_qty' => 10, 'current_balance' => 10]);

        $response = $this->actingAs($user)
            ->from(route('batches.show', $batch))
            ->post(route('batches.adjustments.store', $batch), [
                'quantity' => '0',
                'remarks' => 'No change',
            ]);

        $response->assertRedirect(route('batches.show', $batch));
        $response->assertSessionHasErrors([
            'quantity' => 'Adjustment quantity cannot be zero. Use a positive or negative number.',
        ]);
        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'current_balance' => '10.00']);
        $this->assertDatabaseCount('stock_transactions', 1);
    }

    public function test_adjustment_requires_a_reason(): void
    {
        $user = User::factory()->create();
        $batch = ProductBatch::factory()->create(['initial_qty' => 10, 'current_balance' => 10]);

        $response = $this->actingAs($user)
            ->from(route('batches.show', $batch))
            ->post(route('batches.adjustments.store', $batch), [
                'quantity' => '2',
                'remarks' => '',
            ]);

        $response->assertRedirect(route('batches.show', $batch));
        $response->assertSessionHasErrors(['remarks' => 'A reason is required for every stock adjustment.']);
        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'current_balance' => '10.00']);
        $this->assertDatabaseCount('stock_transactions', 1);
    }
}
