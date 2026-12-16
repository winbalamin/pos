<?php

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class BatchControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_stock_in_creates_a_batch_with_an_opening_in_transaction(): void
    {
        $this->travelTo('2026-12-15 10:00:00');
        $user = User::factory()->create();
        $product = Product::factory()->create(['inventory_code' => 'BEV-001', 'name' => 'Herbal Energy Drink', 'unit' => 'Can']);

        $response = $this->actingAs($user)->post(route('batches.store'), [
            'product_id' => $product->id,
            'batch_no' => ' OCT-2026 ',
            'mfg_date' => '2026-10-01',
            'exp_date' => '2027-10-01',
            'initial_qty' => '10',
            'remarks' => ' Opening stock ',
        ]);

        $batch = ProductBatch::query()->sole();

        $response->assertRedirect(route('batches.show', $batch));
        $response->assertSessionHas('success', 'Stock in recorded for BEV-001 Herbal Energy Drink — batch OCT-2026 now holds 10 Can.');
        $this->assertDatabaseHas('product_batches', [
            'id' => $batch->id,
            'product_id' => $product->id,
            'batch_no' => 'OCT-2026',
            'mfg_date' => '2026-10-01',
            'exp_date' => '2027-10-01',
            'initial_qty' => '10.00',
            'current_balance' => '10.00',
        ]);
        $this->assertDatabaseHas('stock_transactions', [
            'batch_id' => $batch->id,
            'transaction_type' => TransactionType::In->value,
            'quantity' => '10.00',
            'reference' => null,
            'transaction_date' => '2026-12-15 10:00:00',
            'remarks' => 'Opening stock',
        ]);
    }

    public function test_stock_in_rejects_missing_required_fields(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('batches.create'))
            ->post(route('batches.store'), []);

        $response->assertRedirect(route('batches.create'));
        $response->assertSessionHasErrors(['product_id', 'mfg_date', 'exp_date', 'initial_qty']);
        $this->assertDatabaseCount('product_batches', 0);
        $this->assertDatabaseCount('stock_transactions', 0);
    }

    public function test_stock_in_rejects_expire_date_before_manufacturing_date(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('batches.create'))
            ->post(route('batches.store'), [
                'product_id' => $product->id,
                'batch_no' => 'BAD-DATE',
                'mfg_date' => '2026-10-01',
                'exp_date' => '2026-09-30',
                'initial_qty' => '10',
            ]);

        $response->assertRedirect(route('batches.create'));
        $response->assertSessionHasErrors(['exp_date' => 'The expire date must be on or after the manufacturing date.']);
        $this->assertDatabaseCount('product_batches', 0);
    }

    public function test_stock_in_rejects_zero_or_negative_quantity(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('batches.create'))
            ->post(route('batches.store'), [
                'product_id' => $product->id,
                'batch_no' => 'ZERO-QTY',
                'mfg_date' => '2026-10-01',
                'exp_date' => '2027-10-01',
                'initial_qty' => '0',
            ]);

        $response->assertRedirect(route('batches.create'));
        $response->assertSessionHasErrors(['initial_qty' => 'The in quantity must be greater than zero.']);
        $this->assertDatabaseCount('product_batches', 0);
        $this->assertDatabaseCount('stock_transactions', 0);
    }

    public function test_stock_in_rejects_duplicate_batch_number_for_the_same_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        ProductBatch::factory()->for($product)->create(['batch_no' => 'OCT-2026']);

        $response = $this->actingAs($user)
            ->from(route('batches.create'))
            ->post(route('batches.store'), [
                'product_id' => $product->id,
                'batch_no' => 'OCT-2026',
                'mfg_date' => '2026-10-01',
                'exp_date' => '2027-10-01',
                'initial_qty' => '10',
            ]);

        $response->assertRedirect(route('batches.create'));
        $response->assertSessionHasErrors(['batch_no' => 'This batch number already exists for the selected product.']);
        $this->assertDatabaseCount('product_batches', 1);
    }

    public function test_stock_in_allows_the_same_batch_number_for_a_different_product(): void
    {
        $user = User::factory()->create();
        $existingProduct = Product::factory()->create();
        $otherProduct = Product::factory()->create();
        ProductBatch::factory()->for($existingProduct)->create(['batch_no' => 'OCT-2026']);

        $response = $this->actingAs($user)->post(route('batches.store'), [
            'product_id' => $otherProduct->id,
            'batch_no' => 'OCT-2026',
            'mfg_date' => '2026-10-01',
            'exp_date' => '2027-10-01',
            'initial_qty' => '25',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertDatabaseHas('product_batches', [
            'product_id' => $otherProduct->id,
            'batch_no' => 'OCT-2026',
            'current_balance' => '25.00',
        ]);
    }

    public function test_batches_index_filters_by_search_term_and_expiry_status(): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $user = User::factory()->create();
        $product = Product::factory()->create(['inventory_code' => 'BEV-001', 'name' => 'Herbal Energy Drink']);

        ProductBatch::factory()->for($product)->create(['batch_no' => 'LIVE-BATCH', 'exp_date' => '2027-06-01']);
        ProductBatch::factory()->for($product)->expiringSoon()->create(['batch_no' => 'SOON-BATCH']);
        ProductBatch::factory()->for($product)->expired()->create(['batch_no' => 'OLD-BATCH']);

        $this->actingAs($user)->get(route('batches.index', ['search' => 'BEV-001', 'expiry' => 'expiring']))
            ->assertOk()
            ->assertSee('SOON-BATCH')
            ->assertDontSee('LIVE-BATCH')
            ->assertDontSee('OLD-BATCH');

        $this->actingAs($user)->get(route('batches.index', ['search' => 'LIVE']))
            ->assertOk()
            ->assertSee('LIVE-BATCH')
            ->assertDontSee('SOON-BATCH')
            ->assertDontSee('OLD-BATCH');
    }

    public function test_batch_show_page_displays_batch_totals_and_movements(): void
    {
        $user = User::factory()->create();
        $batch = ProductBatch::factory()->create([
            'batch_no' => 'OCT-2026',
            'initial_qty' => 10,
            'current_balance' => 10,
        ]);

        $this->actingAs($user)->get(route('batches.show', $batch))
            ->assertOk()
            ->assertSee('OCT-2026')
            ->assertSee('Opening stock')
            ->assertSee('Adjust stock');
    }

    public function test_batch_edit_page_renders_current_batch_details(): void
    {
        $user = User::factory()->create();
        $batch = ProductBatch::factory()->create([
            'batch_no' => 'OCT-2026',
            'mfg_date' => '2026-10-01',
            'exp_date' => '2027-10-01',
        ]);

        $this->actingAs($user)->get(route('batches.edit', $batch))
            ->assertOk()
            ->assertSee('Edit Batch')
            ->assertSee('OCT-2026')
            ->assertSee('2026-10-01')
            ->assertSee('2027-10-01')
            ->assertSee('Update Batch');
    }

    public function test_batch_details_can_be_updated_without_changing_stock(): void
    {
        $this->travelTo('2026-12-16 09:00:00');
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Herbal Energy Drink']);
        $batch = ProductBatch::factory()->for($product)->create([
            'batch_no' => 'OLD-001',
            'mfg_date' => '2026-10-01',
            'exp_date' => '2027-10-01',
            'initial_qty' => 10,
            'current_balance' => 10,
        ]);

        $response = $this->actingAs($user)->put(route('batches.update', $batch), [
            'batch_no' => ' NEW-001 ',
            'mfg_date' => '2026-09-15',
            'exp_date' => '2027-09-15',
        ]);

        $response->assertRedirect(route('batches.show', $batch));
        $response->assertSessionHas('success', 'Batch NEW-001 for Herbal Energy Drink was updated.');
        $this->assertDatabaseHas('product_batches', [
            'id' => $batch->id,
            'batch_no' => 'NEW-001',
            'mfg_date' => '2026-09-15',
            'exp_date' => '2027-09-15',
            'initial_qty' => '10.00',
            'current_balance' => '10.00',
        ]);
        $this->assertDatabaseCount('stock_transactions', 1);
    }

    public function test_batch_update_allows_keeping_its_own_batch_number(): void
    {
        $user = User::factory()->create();
        $batch = ProductBatch::factory()->create(['batch_no' => 'OCT-2026']);

        $response = $this->actingAs($user)->put(route('batches.update', $batch), [
            'batch_no' => 'OCT-2026',
            'mfg_date' => '2026-10-01',
            'exp_date' => '2027-10-01',
        ]);

        $response->assertRedirect(route('batches.show', $batch));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'batch_no' => 'OCT-2026']);
    }

    public function test_batch_update_rejects_batch_number_used_by_another_batch_of_the_same_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        ProductBatch::factory()->for($product)->create(['batch_no' => 'OCT-2026']);
        $batch = ProductBatch::factory()->for($product)->create(['batch_no' => 'NOV-2026']);

        $response = $this->actingAs($user)
            ->from(route('batches.edit', $batch))
            ->put(route('batches.update', $batch), [
                'batch_no' => 'OCT-2026',
                'mfg_date' => '2026-11-01',
                'exp_date' => '2027-11-01',
            ]);

        $response->assertRedirect(route('batches.edit', $batch));
        $response->assertSessionHasErrors(['batch_no' => 'This batch number already exists for the selected product.']);
        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'batch_no' => 'NOV-2026']);
    }

    public function test_batch_update_rejects_expire_date_before_manufacturing_date(): void
    {
        $user = User::factory()->create();
        $batch = ProductBatch::factory()->create(['mfg_date' => '2026-10-01', 'exp_date' => '2027-10-01']);

        $response = $this->actingAs($user)
            ->from(route('batches.edit', $batch))
            ->put(route('batches.update', $batch), [
                'batch_no' => $batch->batch_no,
                'mfg_date' => '2026-10-01',
                'exp_date' => '2026-09-30',
            ]);

        $response->assertRedirect(route('batches.edit', $batch));
        $response->assertSessionHasErrors(['exp_date' => 'The expire date must be on or after the manufacturing date.']);
        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'exp_date' => '2027-10-01']);
    }

    public function test_batch_update_allows_clearing_the_batch_number(): void
    {
        $user = User::factory()->create();
        $batch = ProductBatch::factory()->create(['batch_no' => 'OCT-2026']);

        $response = $this->actingAs($user)->put(route('batches.update', $batch), [
            'batch_no' => '   ',
            'mfg_date' => '2026-10-01',
            'exp_date' => '2027-10-01',
        ]);

        $response->assertRedirect(route('batches.show', $batch));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'batch_no' => null]);
    }
}
