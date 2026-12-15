<?php

namespace Tests\Feature;

use App\Actions\Stock\ReceiveStockAction;
use App\Actions\Stock\RecordPosSaleAction;
use App\Models\Product;
use App\Models\Sale;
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
            ->assertSee('DEC-2026')
            ->assertSee('1,200.00')
            ->assertSee('6,000.00')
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
            ->assertSee('2,000.00')
            ->assertDontSee('5,000.00');
    }

    public function test_invoice_show_returns_404_for_a_missing_sale(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('invoices.show', 999999))->assertNotFound();
    }
}
