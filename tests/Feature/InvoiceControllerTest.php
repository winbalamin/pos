<?php

namespace Tests\Feature;

use App\Actions\Stock\ReceiveStockAction;
use App\Actions\Stock\RecordPosSaleAction;
use App\Enums\TransactionType;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InvoiceControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $sale = Sale::factory()->create();

        $this->get(route('invoices.index'))->assertRedirect(route('login'));
        $this->get(route('invoices.show', $sale))->assertRedirect(route('login'));
        $this->get(route('invoices.edit', $sale))->assertRedirect(route('login'));
        $this->put(route('invoices.update', $sale), [])->assertRedirect(route('login'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invoiceSearchCases(): array
    {
        return [
            'invoice number' => ['INV-2026-00002'],
            'sale reference' => ['POS-20261215-00002'],
            'customer name' => ['Bob'],
            'customer phone' => ['09999999999'],
        ];
    }

    #[DataProvider('invoiceSearchCases')]
    public function test_invoice_list_search_matches_invoice_reference_or_customer(string $search): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $user = User::factory()->create();

        Sale::factory()->create([
            'invoice_no' => 'INV-2026-00001',
            'reference' => 'POS-20261215-00001',
            'customer_name' => 'Alice',
            'customer_phone' => '09111111111',
            'sold_at' => '2026-12-14 10:00:00',
        ]);
        Sale::factory()->create([
            'invoice_no' => 'INV-2026-00002',
            'reference' => 'POS-20261215-00002',
            'customer_name' => 'Bob',
            'customer_phone' => '09999999999',
            'sold_at' => '2026-12-15 10:00:00',
        ]);

        $response = $this->actingAs($user)->get(route('invoices.index', ['search' => $search]));

        $response->assertOk();
        $response->assertViewHas('sales', fn ($sales): bool => $sales->total() === 1
            && $sales->first()->invoice_no === 'INV-2026-00002');
    }

    public function test_invoice_list_filters_by_date_range(): void
    {
        $user = User::factory()->create();

        Sale::factory()->create(['invoice_no' => 'INV-2026-00001', 'reference' => 'POS-20261201-00001', 'sold_at' => '2026-12-01 10:00:00']);
        Sale::factory()->create(['invoice_no' => 'INV-2026-00002', 'reference' => 'POS-20261215-00002', 'sold_at' => '2026-12-15 10:00:00']);

        $response = $this->actingAs($user)->get(route('invoices.index', [
            'date_from' => '2026-12-10',
            'date_to' => '2026-12-20',
        ]));

        $response->assertOk();
        $response->assertViewHas('sales', fn ($sales): bool => $sales->total() === 1
            && $sales->first()->invoice_no === 'INV-2026-00002');
    }

    public function test_invoice_show_displays_shop_details_customer_line_items_and_total(): void
    {
        $this->travelTo('2026-12-15 16:00:00');
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'inventory_code' => 'BEV-001',
            'name' => 'Herbal Energy Drink',
            'unit' => 'Can',
            'unit_price' => 1200,
        ]);
        $batch = app(ReceiveStockAction::class)->handle([
            'product_id' => $product->id,
            'batch_no' => 'DEC-2026',
            'mfg_date' => '2026-12-01',
            'exp_date' => '2027-12-01',
            'initial_qty' => '10',
        ]);

        $sale = app(RecordPosSaleAction::class)->handle(
            [['batch_id' => $batch->id, 'quantity' => '5']],
            'Daw Mya',
            '09-777-888-999',
            'Paid in cash',
        );

        $response = $this->actingAs($user)->get(route('invoices.show', $sale));

        $response->assertOk()
            ->assertSee('INVOICE')
            ->assertSee(config('shop.name'))
            ->assertSee($sale->invoice_no)
            ->assertSee($sale->reference)
            ->assertSee('Daw Mya')
            ->assertSee('09-777-888-999')
            ->assertSee('Herbal Energy Drink')
            ->assertDontSee('DEC-2026')
            ->assertDontSee('MFG 2026-12-01')
            ->assertDontSee('EXP 2027-12-01')
            ->assertSee('1,200')
            ->assertDontSee('1,200.00')
            ->assertSee('6,000')
            ->assertDontSee('6,000.00')
            ->assertSee('Paid in cash')
            ->assertSee('Print / Save as PDF')
            ->assertSee(config('shop.currency'));
    }

    public function test_invoice_keeps_the_product_name_and_price_used_at_sale_time(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Original Product Name', 'unit_price' => 1000]);
        $batch = app(ReceiveStockAction::class)->handle([
            'product_id' => $product->id,
            'batch_no' => 'SNAP-001',
            'mfg_date' => '2026-10-01',
            'exp_date' => '2027-10-01',
            'initial_qty' => '10',
        ]);

        $sale = app(RecordPosSaleAction::class)->handle([['batch_id' => $batch->id, 'quantity' => '2']]);

        $product->update(['name' => 'Renamed Product', 'unit_price' => 2500]);

        $response = $this->actingAs($user)->get(route('invoices.show', $sale));

        $response->assertOk()
            ->assertSee('Original Product Name')
            ->assertDontSee('Renamed Product')
            ->assertSee('2,000')
            ->assertDontSee('2,000.00')
            ->assertDontSee('5,000');
    }

    public function test_invoice_show_returns_404_for_a_missing_sale(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('invoices.show', 999999))->assertNotFound();
    }

    public function test_invoice_edit_page_renders_editable_fields_and_line_items(): void
    {
        $user = User::factory()->create();
        [$sale, , , $item] = $this->createTestSale();

        $response = $this->actingAs($user)->get(route('invoices.edit', $sale));

        $response->assertOk()
            ->assertSee('Edit Invoice '.$sale->invoice_no)
            ->assertSee('Old Customer')
            ->assertSee('0911')
            ->assertSee('Old remark')
            ->assertSee('name="items['.$item->id.'][quantity]"', false)
            ->assertSee('name="items['.$item->id.'][unit_price]"', false)
            ->assertSee('Update Invoice');
    }

    public function test_invoice_can_be_updated_with_new_customer_details_prices_and_quantity(): void
    {
        $this->travelTo('2026-12-16 10:00:00');
        $user = User::factory()->create();
        [$sale, , $batch, $item] = $this->createTestSale(unitPrice: 1000, stock: 10, quantity: 4);

        $response = $this->actingAs($user)->put(route('invoices.update', $sale), [
            'customer_name' => ' Daw Hla ',
            'customer_phone' => ' 09-999 ',
            'remarks' => ' Corrected invoice ',
            'items' => [
                $item->id => ['quantity' => '5', 'unit_price' => '1200'],
            ],
        ]);

        $response->assertRedirect(route('invoices.show', $sale));
        $response->assertSessionHas('success', "Invoice {$sale->invoice_no} was updated.");
        $this->assertDatabaseHas('sales', [
            'id' => $sale->id,
            'customer_name' => 'Daw Hla',
            'customer_phone' => '09-999',
            'remarks' => 'Corrected invoice',
            'total_amount' => '6000.00',
        ]);
        $this->assertDatabaseHas('sale_items', [
            'id' => $item->id,
            'quantity' => '5.00',
            'unit_price' => '1200.00',
            'line_total' => '6000.00',
        ]);
        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'current_balance' => '5.00']);
        $this->assertDatabaseHas('stock_transactions', [
            'id' => $item->stock_transaction_id,
            'transaction_type' => TransactionType::OutPos->value,
            'quantity' => '5.00',
            'remarks' => 'Corrected invoice',
        ]);
        $this->assertDatabaseCount('stock_transactions', 2);
    }

    public function test_reducing_invoice_quantity_returns_stock_to_the_batch(): void
    {
        $user = User::factory()->create();
        [$sale, , $batch, $item] = $this->createTestSale(unitPrice: 1000, stock: 10, quantity: 4);

        $response = $this->actingAs($user)->put(route('invoices.update', $sale), [
            'customer_name' => 'Old Customer',
            'customer_phone' => '0911',
            'remarks' => 'Old remark',
            'items' => [
                $item->id => ['quantity' => '2', 'unit_price' => '1000'],
            ],
        ]);

        $response->assertRedirect(route('invoices.show', $sale));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'current_balance' => '8.00']);
        $this->assertDatabaseHas('sale_items', ['id' => $item->id, 'quantity' => '2.00', 'line_total' => '2000.00']);
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'total_amount' => '2000.00']);
        $this->assertDatabaseHas('stock_transactions', [
            'id' => $item->stock_transaction_id,
            'transaction_type' => TransactionType::OutPos->value,
            'quantity' => '2.00',
        ]);
    }

    public function test_invoice_update_rejects_quantity_above_the_available_stock(): void
    {
        $user = User::factory()->create();
        [$sale, , $batch, $item] = $this->createTestSale(unitPrice: 1000, stock: 5, quantity: 3);

        $response = $this->actingAs($user)
            ->from(route('invoices.edit', $sale))
            ->put(route('invoices.update', $sale), [
                'customer_name' => 'Old Customer',
                'customer_phone' => '0911',
                'remarks' => 'Old remark',
                'items' => [
                    $item->id => ['quantity' => '6', 'unit_price' => '1000'],
                ],
            ]);

        $response->assertRedirect(route('invoices.edit', $sale));
        $response->assertSessionHasErrors([
            'items' => 'Insufficient stock for TST-001 Test Product (batch TST-001-A): invoice quantity 6 exceeds the available 5 (current balance plus the quantity already on this invoice).',
        ]);
        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'current_balance' => '2.00']);
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'total_amount' => '3000.00']);
        $this->assertDatabaseHas('sale_items', ['id' => $item->id, 'quantity' => '3.00', 'unit_price' => '1000.00', 'line_total' => '3000.00']);
        $this->assertDatabaseHas('stock_transactions', ['id' => $item->stock_transaction_id, 'quantity' => '3.00']);
    }

    public function test_invoice_update_rejects_zero_quantity_and_negative_unit_price(): void
    {
        $user = User::factory()->create();
        [$sale, , , $item] = $this->createTestSale();

        $response = $this->actingAs($user)
            ->from(route('invoices.edit', $sale))
            ->put(route('invoices.update', $sale), [
                'items' => [
                    $item->id => ['quantity' => '0', 'unit_price' => '-1'],
                ],
            ]);

        $response->assertRedirect(route('invoices.edit', $sale));
        $response->assertSessionHasErrors([
            "items.{$item->id}.quantity" => 'Quantity must be greater than zero.',
            "items.{$item->id}.unit_price" => 'Unit price cannot be negative.',
        ]);
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'total_amount' => '4000.00']);
        $this->assertDatabaseHas('sale_items', ['id' => $item->id, 'quantity' => '4.00', 'unit_price' => '1000.00']);
    }

    public function test_invoice_update_rejects_a_decimal_unit_price(): void
    {
        $user = User::factory()->create();
        [$sale, , , $item] = $this->createTestSale();

        $response = $this->actingAs($user)
            ->from(route('invoices.edit', $sale))
            ->put(route('invoices.update', $sale), [
                'items' => [
                    $item->id => ['quantity' => '4', 'unit_price' => '1200.50'],
                ],
            ]);

        $response->assertRedirect(route('invoices.edit', $sale));
        $response->assertSessionHasErrors([
            "items.{$item->id}.unit_price" => 'Unit price must be a whole number.',
        ]);
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'total_amount' => '4000.00']);
        $this->assertDatabaseHas('sale_items', ['id' => $item->id, 'unit_price' => '1000.00', 'line_total' => '4000.00']);
    }

    public function test_invoice_update_requires_every_invoice_line(): void
    {
        $user = User::factory()->create();
        [$sale, , , $item] = $this->createTestSale();

        $response = $this->actingAs($user)
            ->from(route('invoices.edit', $sale))
            ->put(route('invoices.update', $sale), [
                'items' => [],
            ]);

        $response->assertRedirect(route('invoices.edit', $sale));
        $response->assertSessionHasErrors([
            "items.{$item->id}.quantity" => 'Enter a quantity for every invoice line.',
        ]);
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'total_amount' => '4000.00']);
    }

    public function test_updating_a_multi_line_invoice_recalculates_each_line_stock_and_the_total(): void
    {
        $user = User::factory()->create();

        $firstProduct = Product::factory()->create(['unit_price' => 1000]);
        $secondProduct = Product::factory()->create(['unit_price' => 500]);

        $firstBatch = app(ReceiveStockAction::class)->handle([
            'product_id' => $firstProduct->id,
            'batch_no' => 'FIRST-001',
            'mfg_date' => '2026-10-01',
            'exp_date' => '2027-10-01',
            'initial_qty' => '10',
        ]);
        $secondBatch = app(ReceiveStockAction::class)->handle([
            'product_id' => $secondProduct->id,
            'batch_no' => 'SECOND-001',
            'mfg_date' => '2026-10-01',
            'exp_date' => '2027-10-01',
            'initial_qty' => '10',
        ]);

        $sale = app(RecordPosSaleAction::class)->handle([
            ['batch_id' => $firstBatch->id, 'quantity' => '2'],
            ['batch_id' => $secondBatch->id, 'quantity' => '4'],
        ]);
        $sale->load('items');
        $items = $sale->items->keyBy('batch_id');

        $response = $this->actingAs($user)->put(route('invoices.update', $sale), [
            'items' => [
                $items[$firstBatch->id]->id => ['quantity' => '3', 'unit_price' => '1100'],
                $items[$secondBatch->id]->id => ['quantity' => '5', 'unit_price' => '600'],
            ],
        ]);

        $response->assertRedirect(route('invoices.show', $sale));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'total_amount' => '6300.00']);
        $this->assertDatabaseHas('sale_items', ['id' => $items[$firstBatch->id]->id, 'quantity' => '3.00', 'unit_price' => '1100.00', 'line_total' => '3300.00']);
        $this->assertDatabaseHas('sale_items', ['id' => $items[$secondBatch->id]->id, 'quantity' => '5.00', 'unit_price' => '600.00', 'line_total' => '3000.00']);
        $this->assertDatabaseHas('product_batches', ['id' => $firstBatch->id, 'current_balance' => '7.00']);
        $this->assertDatabaseHas('product_batches', ['id' => $secondBatch->id, 'current_balance' => '5.00']);
        $this->assertDatabaseHas('stock_transactions', ['id' => $items[$firstBatch->id]->stock_transaction_id, 'quantity' => '3.00']);
        $this->assertDatabaseHas('stock_transactions', ['id' => $items[$secondBatch->id]->stock_transaction_id, 'quantity' => '5.00']);
    }

    /**
     * @return array{0: Sale, 1: Product, 2: ProductBatch, 3: SaleItem}
     */
    private function createTestSale(int $unitPrice = 1000, int $stock = 10, int $quantity = 4): array
    {
        $product = Product::factory()->create([
            'inventory_code' => 'TST-001',
            'name' => 'Test Product',
            'unit' => 'Can',
            'unit_price' => $unitPrice,
        ]);

        $batch = app(ReceiveStockAction::class)->handle([
            'product_id' => $product->id,
            'batch_no' => 'TST-001-A',
            'mfg_date' => '2026-10-01',
            'exp_date' => '2027-10-01',
            'initial_qty' => (string) $stock,
        ]);

        $sale = app(RecordPosSaleAction::class)->handle(
            [['batch_id' => $batch->id, 'quantity' => (string) $quantity]],
            'Old Customer',
            '0911',
            'Old remark',
        );
        $sale->load('items');

        return [$sale, $product, $batch, $sale->items->first()];
    }
}
