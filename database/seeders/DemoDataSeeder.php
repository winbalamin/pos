<?php

namespace Database\Seeders;

use App\Actions\Stock\ReceiveStockAction;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * Seed sample products and batches following the PRD example
     * (October, November and December batches of 10 cans each).
     */
    public function run(ReceiveStockAction $receiveStock): void
    {
        $products = [
            ['inventory_code' => 'BEV-001', 'name' => 'Herbal Energy Drink 250ml', 'unit' => 'Can', 'unit_price' => 1200],
            ['inventory_code' => 'BEV-002', 'name' => 'Sparkling Water 500ml', 'unit' => 'Bottle', 'unit_price' => 800],
            ['inventory_code' => 'SNK-001', 'name' => 'Roasted Almonds 150g', 'unit' => 'Box', 'unit_price' => 4500],
        ];

        foreach ($products as $attributes) {
            Product::query()->firstOrCreate(
                ['inventory_code' => $attributes['inventory_code']],
                $attributes,
            );
        }

        $energyDrink = Product::query()->where('inventory_code', 'BEV-001')->firstOrFail();

        if ($energyDrink->batches()->doesntExist()) {
            $batches = [
                ['batch_no' => 'OCT-2026', 'mfg_date' => '2026-10-01', 'exp_date' => '2027-10-01', 'initial_qty' => 10],
                ['batch_no' => 'NOV-2026', 'mfg_date' => '2026-11-01', 'exp_date' => '2027-11-01', 'initial_qty' => 10],
                ['batch_no' => 'DEC-2026', 'mfg_date' => '2026-12-01', 'exp_date' => '2027-12-01', 'initial_qty' => 10],
            ];

            foreach ($batches as $batch) {
                $receiveStock->handle([...$batch, 'product_id' => $energyDrink->id, 'remarks' => 'Opening stock (demo)']);
            }
        }

        $sparklingWater = Product::query()->where('inventory_code', 'BEV-002')->firstOrFail();

        if ($sparklingWater->batches()->doesntExist()) {
            $receiveStock->handle([
                'product_id' => $sparklingWater->id,
                'batch_no' => 'SOON-2026',
                'mfg_date' => now()->subMonths(11)->toDateString(),
                'exp_date' => now()->addDays(12)->toDateString(),
                'initial_qty' => 24,
                'remarks' => 'Opening stock (demo)',
            ]);
        }

        $almonds = Product::query()->where('inventory_code', 'SNK-001')->firstOrFail();

        if ($almonds->batches()->doesntExist()) {
            $receiveStock->handle([
                'product_id' => $almonds->id,
                'batch_no' => 'OLD-2025',
                'mfg_date' => now()->subMonths(14)->toDateString(),
                'exp_date' => now()->subDays(3)->toDateString(),
                'initial_qty' => 8,
                'remarks' => 'Opening stock (demo)',
            ]);
        }
    }
}
