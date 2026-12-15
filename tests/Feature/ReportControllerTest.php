<?php

namespace Tests\Feature;

use App\Actions\Stock\AdjustStockAction;
use App\Actions\Stock\ReceiveStockAction;
use App\Actions\Stock\RecordPosSaleAction;
use App\Enums\TransactionType;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use ZipArchive;

class ReportControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_inventory_report_summarizes_products_and_batches_with_in_out_and_balance(): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $user = User::factory()->create();
        $product = Product::factory()->create(['inventory_code' => 'BEV-001', 'name' => 'Herbal Energy Drink', 'unit' => 'Can']);

        $october = $this->receiveBatch($product, 'OCT-2026', '2026-10-01', '2027-10-01', '10');
        $november = $this->receiveBatch($product, 'NOV-2026', '2026-11-01', '2027-11-01', '20');

        app(RecordPosSaleAction::class)->handle([['batch_id' => $october->id, 'quantity' => '4']]);
        app(AdjustStockAction::class)->handle($november, '-2', 'Damaged in storage');

        $response = $this->actingAs($user)->get(route('reports.inventory'));

        $response->assertOk()
            ->assertSee('Stock Balance')
            ->assertSee('Herbal Energy Drink')
            ->assertSee('OCT-2026')
            ->assertSee('NOV-2026');

        $response->assertViewHas('totals', fn (array $totals): bool => $totals === [
            'products' => 1,
            'batches' => 2,
            'in_qty' => '30.00',
            'out_qty' => '6.00',
            'balance' => '24.00',
        ]);

        $response->assertViewHas('summaryRows', function (Collection $rows): bool {
            $row = $rows->sole();

            return $row['product']->inventory_code === 'BEV-001'
                && $row['batches_count'] === 2
                && $row['in_qty'] === '30.00'
                && $row['out_qty'] === '6.00'
                && $row['balance'] === '24.00';
        });

        $response->assertViewHas('batches', function ($batches): bool {
            $rows = $batches->getCollection()->keyBy('batch_no');

            return $batches->total() === 2
                && $rows['OCT-2026']->inQty() === '10.00'
                && $rows['OCT-2026']->outQty() === '4.00'
                && $rows['OCT-2026']->current_balance === '6.00'
                && $rows['NOV-2026']->inQty() === '20.00'
                && $rows['NOV-2026']->outQty() === '2.00'
                && $rows['NOV-2026']->current_balance === '18.00';
        });
    }

    public function test_inventory_report_filters_by_manufacturing_date_range(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['inventory_code' => 'BEV-001']);
        $this->receiveBatch($product, 'OCT-2026', '2026-10-01', '2027-10-01', '10');
        $this->receiveBatch($product, 'NOV-2026', '2026-11-01', '2027-11-01', '15');

        $response = $this->actingAs($user)->get(route('reports.inventory', [
            'mfg_from' => '2026-10-01',
            'mfg_to' => '2026-10-31',
        ]));

        $response->assertOk();
        $response->assertViewHas('batches', fn ($batches): bool => $batches->total() === 1 && $batches->first()->batch_no === 'OCT-2026');
        $response->assertViewHas('totals', fn (array $totals): bool => $totals['in_qty'] === '10.00' && $totals['balance'] === '10.00');
    }

    public function test_inventory_report_filters_by_expire_date_range(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['inventory_code' => 'BEV-001']);
        $this->receiveBatch($product, 'JAN-2027', '2026-10-01', '2027-01-15', '10');
        $this->receiveBatch($product, 'MAR-2027', '2026-11-01', '2027-03-20', '15');

        $response = $this->actingAs($user)->get(route('reports.inventory', [
            'exp_from' => '2027-01-01',
            'exp_to' => '2027-01-31',
        ]));

        $response->assertOk();
        $response->assertViewHas('batches', fn ($batches): bool => $batches->total() === 1 && $batches->first()->batch_no === 'JAN-2027');
        $response->assertViewHas('totals', fn (array $totals): bool => $totals['balance'] === '10.00');
    }

    /**
     * @return array<string, array{string, array<int, string>}>
     */
    public static function expiryStatusCases(): array
    {
        return [
            'expired batches' => ['expired', ['EXPIRED-BATCH']],
            'batches expiring within 30 days' => ['expiring', ['EXPIRING-BATCH']],
            'batches beyond 30 days' => ['ok', ['OK-BATCH', 'EMPTY-BATCH']],
            'batches with zero balance' => ['out', ['EMPTY-BATCH']],
        ];
    }

    /**
     * @param  array<int, string>  $expectedBatches
     */
    #[DataProvider('expiryStatusCases')]
    public function test_inventory_report_filters_by_expiry_status(string $expiry, array $expectedBatches): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $user = User::factory()->create();
        $product = Product::factory()->create();

        ProductBatch::factory()->for($product)->expired()->create(['batch_no' => 'EXPIRED-BATCH']);
        ProductBatch::factory()->for($product)->expiringSoon()->create(['batch_no' => 'EXPIRING-BATCH']);
        ProductBatch::factory()->for($product)->create([
            'batch_no' => 'OK-BATCH',
            'mfg_date' => '2026-11-01',
            'exp_date' => '2027-06-01',
            'initial_qty' => 10,
            'current_balance' => 10,
        ]);
        ProductBatch::factory()->for($product)->create([
            'batch_no' => 'EMPTY-BATCH',
            'mfg_date' => '2026-11-01',
            'exp_date' => '2027-06-01',
            'initial_qty' => 10,
            'current_balance' => 0,
        ]);

        $response = $this->actingAs($user)->get(route('reports.inventory', ['expiry' => $expiry]));

        $response->assertOk();
        $response->assertViewHas('batches', fn ($batches): bool => $batches->getCollection()->pluck('batch_no')->all() === $expectedBatches);

        foreach ($expectedBatches as $expectedBatch) {
            $response->assertSee($expectedBatch);
        }
    }

    public function test_inventory_report_rejects_invalid_filter_dates(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('reports.inventory'))
            ->get(route('reports.inventory', [
                'exp_from' => '2027-02-01',
                'exp_to' => '2027-01-01',
            ]));

        $response->assertRedirect(route('reports.inventory'));
        $response->assertSessionHasErrors('exp_to');
    }

    public function test_inventory_report_export_downloads_filtered_batches_as_xlsx(): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $user = User::factory()->create();
        $product = Product::factory()->create(['inventory_code' => 'BEV-001', 'name' => 'Herbal Energy Drink', 'unit' => 'Can']);
        $october = $this->receiveBatch($product, 'OCT-2026', '2026-10-01', '2027-10-01', '10');
        $this->receiveBatch($product, 'NOV-2026', '2026-11-01', '2027-11-01', '15');
        app(RecordPosSaleAction::class)->handle([['batch_id' => $october->id, 'quantity' => '4']]);

        $response = $this->actingAs($user)->get(route('reports.inventory.export', [
            'search' => 'OCT-2026',
        ]));

        $response->assertOk();
        $response->assertDownload('inventory-report-20261215-090000.xlsx');
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $sheet = $this->readFirstSheet($response);
        $this->assertStringContainsString('Inventory Code', $sheet);
        $this->assertStringContainsString('OCT-2026', $sheet);
        $this->assertStringContainsString('BEV-001', $sheet);
        $this->assertStringNotContainsString('NOV-2026', $sheet);
    }

    public function test_movements_report_lists_in_pos_and_adjustment_transactions(): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $user = User::factory()->create();
        $product = Product::factory()->create(['inventory_code' => 'BEV-001', 'name' => 'Herbal Energy Drink']);
        $batch = $this->receiveBatch($product, 'OCT-2026', '2026-10-01', '2027-10-01', '10');
        app(RecordPosSaleAction::class)->handle([['batch_id' => $batch->id, 'quantity' => '3']]);
        app(AdjustStockAction::class)->handle($batch, '1', 'Found one extra can');

        $response = $this->actingAs($user)->get(route('reports.movements'));

        $response->assertOk()
            ->assertSee('Herbal Energy Drink')
            ->assertSee('POS Sale')
            ->assertSee('Adjustment');

        $response->assertViewHas('transactions', function ($transactions): bool {
            $types = $transactions->getCollection()->pluck('transaction_type')->all();

            return $transactions->total() === 3
                && $types === [TransactionType::Adjustment, TransactionType::OutPos, TransactionType::In];
        });
    }

    public function test_movements_report_filters_by_transaction_type(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $batch = $this->receiveBatch($product, 'OCT-2026', '2026-10-01', '2027-10-01', '10');
        app(RecordPosSaleAction::class)->handle([['batch_id' => $batch->id, 'quantity' => '3']]);

        $response = $this->actingAs($user)->get(route('reports.movements', ['type' => 'OUT_POS']));

        $response->assertOk();
        $response->assertViewHas('transactions', function ($transactions): bool {
            return $transactions->total() === 1
                && $transactions->first()->transaction_type === TransactionType::OutPos;
        });
    }

    public function test_movements_report_filters_by_date_range(): void
    {
        $this->travelTo('2026-12-01 10:00:00');
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $batch = $this->receiveBatch($product, 'OCT-2026', '2026-10-01', '2027-10-01', '10');

        $this->travelTo('2026-12-10 10:00:00');
        app(RecordPosSaleAction::class)->handle([['batch_id' => $batch->id, 'quantity' => '3']]);

        $this->travelTo('2026-12-15 10:00:00');
        app(AdjustStockAction::class)->handle($batch, '1', 'Found one extra can');

        $response = $this->actingAs($user)->get(route('reports.movements', [
            'date_from' => '2026-12-09',
            'date_to' => '2026-12-11',
        ]));

        $response->assertOk();
        $response->assertViewHas('transactions', function ($transactions): bool {
            return $transactions->total() === 1
                && $transactions->first()->transaction_type === TransactionType::OutPos
                && $transactions->first()->transaction_date->toDateString() === '2026-12-10';
        });
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function movementSearchCases(): array
    {
        return [
            'sale reference' => ['POS-', 'OUT_POS'],
            'remarks' => ['Customer Beta', 'OUT_POS'],
            'product inventory code' => ['BEV-001', 'IN'],
            'batch number' => ['OCT-2026', 'IN'],
        ];
    }

    #[DataProvider('movementSearchCases')]
    public function test_movements_report_search_matches_reference_remarks_product_or_batch(string $search, string $expectedType): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $user = User::factory()->create();
        $alpha = Product::factory()->create(['inventory_code' => 'BEV-001', 'name' => 'Herbal Energy Drink']);
        $beta = Product::factory()->create(['inventory_code' => 'BEV-002', 'name' => 'Sparkling Water']);

        $this->receiveBatch($alpha, 'OCT-2026', '2026-10-01', '2027-10-01', '10', 'Opening stock');
        $betaBatch = $this->receiveBatch($beta, 'NOV-2026', '2026-11-01', '2027-11-01', '20', 'Opening stock');
        app(RecordPosSaleAction::class)->handle(
            [['batch_id' => $betaBatch->id, 'quantity' => '5']],
            null,
            null,
            'Customer Beta',
        );

        $response = $this->actingAs($user)->get(route('reports.movements', ['search' => $search]));

        $response->assertOk();
        $response->assertViewHas('transactions', fn ($transactions): bool => $transactions->total() === 1
            && $transactions->first()->transaction_type->value === $expectedType);
    }

    public function test_movements_export_downloads_filtered_transactions_as_xlsx(): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $user = User::factory()->create();
        $product = Product::factory()->create(['inventory_code' => 'BEV-001', 'name' => 'Herbal Energy Drink']);
        $batch = $this->receiveBatch($product, 'OCT-2026', '2026-10-01', '2027-10-01', '10');
        $reference = app(RecordPosSaleAction::class)->handle(
            [['batch_id' => $batch->id, 'quantity' => '3']],
            'Customer A',
            null,
            'Customer A',
        )->reference;

        $response = $this->actingAs($user)->get(route('reports.movements.export', ['type' => 'OUT_POS']));

        $response->assertOk();
        $response->assertDownload('stock-movements-20261215-090000.xlsx');

        $sheet = $this->readFirstSheet($response);
        $this->assertStringContainsString('Reference', $sheet);
        $this->assertStringContainsString($reference, $sheet);
        $this->assertStringContainsString('POS Sale', $sheet);
        $this->assertStringContainsString('Customer A', $sheet);
        $this->assertStringNotContainsString('Opening stock', $sheet);
    }

    private function receiveBatch(
        Product $product,
        string $batchNo,
        string $mfgDate,
        string $expDate,
        string $quantity,
        ?string $remarks = null,
    ): ProductBatch {
        return app(ReceiveStockAction::class)->handle([
            'product_id' => $product->id,
            'batch_no' => $batchNo,
            'mfg_date' => $mfgDate,
            'exp_date' => $expDate,
            'initial_qty' => $quantity,
            'remarks' => $remarks,
        ]);
    }

    private function readFirstSheet(TestResponse $response): string
    {
        $path = $response->baseResponse->getFile()->getPathname();
        $archive = new ZipArchive;
        $this->assertTrue($archive->open($path));
        $sheet = $archive->getFromName('xl/worksheets/sheet1.xml');
        $archive->close();
        @unlink($path);

        $this->assertIsString($sheet);

        return $sheet;
    }
}
