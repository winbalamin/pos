<?php

namespace Tests\Feature;

use App\Actions\Stock\ReceiveStockAction;
use App\Actions\Stock\RecordPosSaleAction;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_dashboard_renders_onboarding_state_when_no_products_exist(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Start by adding your first product');
    }

    public function test_dashboard_shows_stock_totals_and_expiry_alerts(): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $user = User::factory()->create();

        $expiringProduct = Product::factory()->create(['name' => 'Sparkling Water']);
        $expiredProduct = Product::factory()->create(['name' => 'Roasted Almonds']);
        $okProduct = Product::factory()->create(['name' => 'Herbal Energy Drink']);

        ProductBatch::factory()->for($expiringProduct)->expiringSoon()->create(['initial_qty' => 10, 'current_balance' => 10]);
        ProductBatch::factory()->for($expiredProduct)->expired()->create(['initial_qty' => 8, 'current_balance' => 8]);
        $okBatch = app(ReceiveStockAction::class)->handle([
            'product_id' => $okProduct->id,
            'batch_no' => 'DEC-2026',
            'mfg_date' => '2026-12-01',
            'exp_date' => '2027-12-01',
            'initial_qty' => '30',
        ]);
        app(RecordPosSaleAction::class)->handle([['batch_id' => $okBatch->id, 'quantity' => '5']]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Sparkling Water')
            ->assertSee('Herbal Energy Drink');

        $response->assertViewHas('stats', fn (array $stats): bool => $stats === [
            'products' => 3,
            'batches_in_stock' => 3,
            'total_balance' => '43',
            'expiring_soon' => 1,
            'expired' => 1,
        ]);

        $response->assertViewHas('expiringBatches', function ($batches): bool {
            return $batches->count() === 2
                && $batches->first()->isExpired()
                && $batches->last()->isExpiringSoon();
        });
    }
}
