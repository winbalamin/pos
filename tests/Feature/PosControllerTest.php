<?php

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Sale;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PosControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_pos_page_renders_products_and_their_in_stock_batches(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['inventory_code' => 'BEV-001', 'name' => 'Herbal Energy Drink', 'unit' => 'Can']);
        ProductBatch::factory()->for($product)->create(['batch_no' => 'IN-STOCK', 'exp_date' => '2027-06-01']);
        ProductBatch::factory()->for($product)->create(['batch_no' => 'EMPTY-BATCH', 'initial_qty' => 5, 'current_balance' => 0]);

        $response = $this->actingAs($user)->get(route('pos.index'));

        $response->assertOk()
            ->assertSee('Herbal Energy Drink')
            ->assertSee('IN-STOCK')
            ->assertDontSee('EMPTY-BATCH');
    }

    public function test_sale_deducts_only_from_the_manually_selected_batch(): void
    {
        $this->travelTo('2026-12-15 14:30:00');
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'inventory_code' => 'BEV-001',
            'name' => 'Herbal Energy Drink',
            'unit' => 'Can',
            'unit_price' => 1250,
        ]);

        $october = ProductBatch::factory()->for($product)->create(['batch_no' => 'OCT-2026', 'mfg_date' => '2026-10-01', 'exp_date' => '2027-10-01', 'initial_qty' => 10, 'current_balance' => 10]);
        $november = ProductBatch::factory()->for($product)->create(['batch_no' => 'NOV-2026', 'mfg_date' => '2026-11-01', 'exp_date' => '2027-11-01', 'initial_qty' => 10, 'current_balance' => 10]);
        $december = ProductBatch::factory()->for($product)->create(['batch_no' => 'DEC-2026', 'mfg_date' => '2026-12-01', 'exp_date' => '2027-12-01', 'initial_qty' => 10, 'current_balance' => 10]);

        $response = $this->actingAs($user)->postJson(route('pos.sales.store'), [
            'lines' => [
                ['batch_id' => $december->id, 'quantity' => '5'],
            ],
            'customer_name' => 'Customer A',
            'customer_phone' => '09-123-456-789',
            'remarks' => 'Deliver after 5pm',
        ]);

        $response->assertOk();
        $sale = Sale::query()->sole();
        $reference = $response->json('reference');
        $this->assertSame($sale->reference, $reference);
        $this->assertMatchesRegularExpression('/^POS-20261215-\d{5}$/', $reference);
        $this->assertMatchesRegularExpression('/^INV-2026-\d{5}$/', $sale->invoice_no);
        $response->assertJsonPath('invoice_no', $sale->invoice_no);
        $response->assertJsonPath('redirect', route('invoices.show', $sale));
        $response->assertSessionHas('success', "Sale {$reference} recorded. Invoice {$sale->invoice_no} is ready.");

        $this->assertDatabaseHas('product_batches', ['id' => $october->id, 'current_balance' => '10.00']);
        $this->assertDatabaseHas('product_batches', ['id' => $november->id, 'current_balance' => '10.00']);
        $this->assertDatabaseHas('product_batches', ['id' => $december->id, 'current_balance' => '5.00']);

        $saleTransaction = StockTransaction::query()->where('transaction_type', TransactionType::OutPos)->sole();
        $this->assertSame($december->id, $saleTransaction->batch_id);
        $this->assertSame('5.00', $saleTransaction->quantity);
        $this->assertSame($reference, $saleTransaction->reference);
        $this->assertSame('Deliver after 5pm', $saleTransaction->remarks);
        $this->assertSame('2026-12-15 14:30:00', $saleTransaction->transaction_date->format('Y-m-d H:i:s'));

        $this->assertDatabaseHas('sales', [
            'id' => $sale->id,
            'invoice_no' => $sale->invoice_no,
            'reference' => $reference,
            'customer_name' => 'Customer A',
            'customer_phone' => '09-123-456-789',
            'remarks' => 'Deliver after 5pm',
            'total_amount' => '6250.00',
            'sold_at' => '2026-12-15 14:30:00',
        ]);
        $this->assertDatabaseHas('sale_items', [
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'batch_id' => $december->id,
            'stock_transaction_id' => $saleTransaction->id,
            'product_name' => 'Herbal Energy Drink',
            'unit' => 'Can',
            'batch_no' => 'DEC-2026',
            'quantity' => '5.00',
            'unit_price' => '1250.00',
            'line_total' => '6250.00',
        ]);
        $this->assertSame(1, $sale->items()->count());
    }

    public function test_sale_with_multiple_batches_shares_one_reference_and_deducts_each_batch(): void
    {
        $this->travelTo('2026-12-15 15:00:00');
        $user = User::factory()->create();
        $energyDrink = Product::factory()->create(['unit_price' => 1500]);
        $sparklingWater = Product::factory()->create(['unit_price' => 500]);
        $energyBatch = ProductBatch::factory()->for($energyDrink)->create(['initial_qty' => 10, 'current_balance' => 10]);
        $waterBatch = ProductBatch::factory()->for($sparklingWater)->create(['initial_qty' => 20, 'current_balance' => 20]);

        $response = $this->actingAs($user)->postJson(route('pos.sales.store'), [
            'lines' => [
                ['batch_id' => $energyBatch->id, 'quantity' => '2'],
                ['batch_id' => $waterBatch->id, 'quantity' => '7'],
            ],
        ]);

        $response->assertOk();
        $sale = Sale::query()->sole();
        $reference = $response->json('reference');
        $this->assertSame($sale->reference, $reference);
        $this->assertMatchesRegularExpression('/^POS-20261215-\d{5}$/', $reference);

        $this->assertDatabaseHas('product_batches', ['id' => $energyBatch->id, 'current_balance' => '8.00']);
        $this->assertDatabaseHas('product_batches', ['id' => $waterBatch->id, 'current_balance' => '13.00']);

        $saleTransactions = StockTransaction::query()->where('transaction_type', TransactionType::OutPos)->orderBy('id')->get();
        $this->assertCount(2, $saleTransactions);
        $this->assertSame([$reference, $reference], $saleTransactions->pluck('reference')->all());
        $this->assertSame(['2.00', '7.00'], $saleTransactions->pluck('quantity')->all());

        $this->assertSame('6500.00', $sale->total_amount);
        $items = $sale->items()->orderBy('id')->get();
        $this->assertCount(2, $items);
        $this->assertSame(['2.00', '7.00'], $items->pluck('quantity')->all());
        $this->assertSame(['1500.00', '500.00'], $items->pluck('unit_price')->all());
        $this->assertSame(['3000.00', '3500.00'], $items->pluck('line_total')->all());
    }

    public function test_duplicate_lines_for_the_same_batch_are_aggregated(): void
    {
        $this->travelTo('2026-12-15 15:00:00');
        $user = User::factory()->create();
        $product = Product::factory()->create(['unit_price' => 1000]);
        $batch = ProductBatch::factory()->for($product)->create(['initial_qty' => 10, 'current_balance' => 10]);

        $response = $this->actingAs($user)->postJson(route('pos.sales.store'), [
            'lines' => [
                ['batch_id' => $batch->id, 'quantity' => '3'],
                ['batch_id' => $batch->id, 'quantity' => '4'],
            ],
        ]);

        $response->assertOk();
        $saleTransaction = StockTransaction::query()->where('transaction_type', TransactionType::OutPos)->sole();
        $this->assertSame('7.00', $saleTransaction->quantity);
        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'current_balance' => '3.00']);
        $this->assertDatabaseHas('sales', ['reference' => $saleTransaction->reference, 'total_amount' => '7000.00']);
        $this->assertDatabaseCount('sale_items', 1);
    }

    public function test_sale_can_sell_the_entire_batch_balance(): void
    {
        $user = User::factory()->create();
        $batch = ProductBatch::factory()->create(['initial_qty' => 10, 'current_balance' => 10]);

        $this->actingAs($user)->postJson(route('pos.sales.store'), [
            'lines' => [['batch_id' => $batch->id, 'quantity' => '10']],
        ])->assertOk();

        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'current_balance' => '0.00']);

        $this->actingAs($user)->postJson(route('pos.sales.store'), [
            'lines' => [['batch_id' => $batch->id, 'quantity' => '1']],
        ])->assertStatus(422)->assertJsonValidationErrors('lines');

        $this->assertDatabaseCount('sales', 1);
    }

    public function test_sale_rejects_quantity_above_the_selected_batch_balance(): void
    {
        $this->travelTo('2026-12-15 15:00:00');
        $user = User::factory()->create();
        $product = Product::factory()->create(['inventory_code' => 'BEV-001', 'name' => 'Herbal Energy Drink']);
        $batch = ProductBatch::factory()->for($product)->create(['batch_no' => 'OCT-2026', 'initial_qty' => 10, 'current_balance' => 10]);

        $response = $this->actingAs($user)->postJson(route('pos.sales.store'), [
            'lines' => [['batch_id' => $batch->id, 'quantity' => '11']],
        ]);

        $response->assertStatus(422);
        $this->assertSame(
            ['Insufficient stock for BEV-001 Herbal Energy Drink (batch OCT-2026): requested 11, available 10.'],
            $response->json('errors.lines'),
        );
        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'current_balance' => '10.00']);
        $this->assertDatabaseCount('stock_transactions', 1);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
    }

    public function test_failed_multi_batch_sale_leaves_every_batch_unchanged(): void
    {
        $user = User::factory()->create();
        $sufficientBatch = ProductBatch::factory()->create(['initial_qty' => 10, 'current_balance' => 10]);
        $shortBatch = ProductBatch::factory()->create(['initial_qty' => 2, 'current_balance' => 2]);

        $response = $this->actingAs($user)->postJson(route('pos.sales.store'), [
            'lines' => [
                ['batch_id' => $sufficientBatch->id, 'quantity' => '5'],
                ['batch_id' => $shortBatch->id, 'quantity' => '5'],
            ],
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('lines');
        $this->assertDatabaseHas('product_batches', ['id' => $sufficientBatch->id, 'current_balance' => '10.00']);
        $this->assertDatabaseHas('product_batches', ['id' => $shortBatch->id, 'current_balance' => '2.00']);
        $this->assertDatabaseMissing('stock_transactions', ['transaction_type' => TransactionType::OutPos->value]);
        $this->assertDatabaseCount('stock_transactions', 2);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
    }

    public function test_duplicate_lines_are_aggregated_before_the_stock_check(): void
    {
        $user = User::factory()->create();
        $batch = ProductBatch::factory()->create(['initial_qty' => 5, 'current_balance' => 5]);

        $response = $this->actingAs($user)->postJson(route('pos.sales.store'), [
            'lines' => [
                ['batch_id' => $batch->id, 'quantity' => '3'],
                ['batch_id' => $batch->id, 'quantity' => '3'],
            ],
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('lines');
        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'current_balance' => '5.00']);
        $this->assertDatabaseMissing('stock_transactions', ['transaction_type' => TransactionType::OutPos->value]);
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_sale_requires_at_least_one_line(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('pos.sales.store'), [
            'lines' => [],
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('errors.lines.0', 'Add at least one batch to the sale.');
    }

    public function test_sale_rejects_non_positive_quantity(): void
    {
        $user = User::factory()->create();
        $batch = ProductBatch::factory()->create();

        $response = $this->actingAs($user)->postJson(route('pos.sales.store'), [
            'lines' => [['batch_id' => $batch->id, 'quantity' => '0']],
        ]);

        $response->assertStatus(422);
        $this->assertSame(
            ['lines.0.quantity' => ['Quantity must be greater than zero.']],
            $response->json('errors'),
        );
        $this->assertDatabaseCount('stock_transactions', 1);
    }

    public function test_sale_rejects_quantity_with_more_than_two_decimals(): void
    {
        $user = User::factory()->create();
        $batch = ProductBatch::factory()->create();

        $response = $this->actingAs($user)->postJson(route('pos.sales.store'), [
            'lines' => [['batch_id' => $batch->id, 'quantity' => '1.005']],
        ]);

        $response->assertStatus(422);
        $this->assertSame(
            ['lines.0.quantity' => ['Quantity may have at most 2 decimal places.']],
            $response->json('errors'),
        );
        $this->assertDatabaseCount('stock_transactions', 1);
    }

    public function test_sale_rejects_unknown_batch(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('pos.sales.store'), [
            'lines' => [['batch_id' => 999999, 'quantity' => '1']],
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('lines.0.batch_id');
        $this->assertDatabaseCount('stock_transactions', 0);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
    }

    public function test_non_json_sale_request_redirects_to_the_invoice_with_flash_message(): void
    {
        $user = User::factory()->create();
        $batch = ProductBatch::factory()->create(['initial_qty' => 10, 'current_balance' => 10]);

        $response = $this->actingAs($user)->post(route('pos.sales.store'), [
            'lines' => [['batch_id' => $batch->id, 'quantity' => '2']],
        ]);

        $sale = Sale::query()->sole();

        $response->assertRedirect(route('invoices.show', $sale));
        $response->assertSessionHas('success', "Sale {$sale->reference} recorded. Invoice {$sale->invoice_no} is ready.");
        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'current_balance' => '8.00']);
        $this->assertDatabaseCount('sale_items', 1);
    }

    public function test_sale_validates_customer_fields(): void
    {
        $user = User::factory()->create();
        $batch = ProductBatch::factory()->create();

        $response = $this->actingAs($user)->postJson(route('pos.sales.store'), [
            'lines' => [['batch_id' => $batch->id, 'quantity' => '1']],
            'customer_name' => str_repeat('A', 256),
            'customer_phone' => str_repeat('9', 51),
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['customer_name', 'customer_phone']);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
    }

    public function test_database_rejects_a_negative_batch_balance(): void
    {
        $batch = ProductBatch::factory()->create(['initial_qty' => 10, 'current_balance' => 10]);

        try {
            DB::transaction(function () use ($batch): void {
                DB::table('product_batches')->where('id', $batch->id)->update(['current_balance' => -1]);
            });
            $this->fail('The database accepted a negative stock balance.');
        } catch (QueryException) {
            // Expected: the CHECK constraint blocks negative stock.
        }

        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'current_balance' => '10.00']);
    }
}
