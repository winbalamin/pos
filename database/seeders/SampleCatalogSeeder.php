<?php

namespace Database\Seeders;

use App\Actions\Stock\ReceiveStockAction;
use App\Models\Product;
use Illuminate\Database\Seeder;

class SampleCatalogSeeder extends Seeder
{
    /**
     * Seed a realistic sample catalogue of cosmetics and pharmacy products
     * commonly found in the Myanmar market, each with opening batches.
     */
    public function run(ReceiveStockAction $receiveStock): void
    {
        $today = now()->startOfDay();

        foreach ($this->catalogue() as $definition) {
            $product = Product::query()->firstOrCreate(
                ['inventory_code' => $definition['inventory_code']],
                [
                    'name' => $definition['name'],
                    'unit' => $definition['unit'],
                    'unit_price' => $definition['unit_price'],
                ],
            );

            if ($product->batches()->exists()) {
                continue;
            }

            foreach ($definition['batches'] as $index => $batch) {
                $mfgDate = $today->copy()->subMonths($batch['mfg_months_ago']);
                $expDate = isset($batch['exp_in_days'])
                    ? $today->copy()->addDays($batch['exp_in_days'])
                    : $today->copy()->addMonths($batch['exp_months']);

                $receiveStock->handle([
                    'product_id' => $product->id,
                    'batch_no' => $definition['inventory_code'].'-'.chr(65 + $index),
                    'mfg_date' => $mfgDate->toDateString(),
                    'exp_date' => $expDate->toDateString(),
                    'initial_qty' => $batch['quantity'],
                    'remarks' => 'Sample catalogue opening stock',
                ]);
            }
        }
    }

    /**
     * @return array<int, array{
     *     inventory_code: string,
     *     name: string,
     *     unit: string,
     *     unit_price: int,
     *     batches: array<int, array{mfg_months_ago: int, quantity: int, exp_months?: int, exp_in_days?: int}>
     * }>
     */
    private function catalogue(): array
    {
        return [
            [
                'inventory_code' => 'COS-001',
                'name' => "Pond's White Beauty Facial Foam 100g",
                'unit' => 'Tube',
                'unit_price' => 8500,
                'batches' => [
                    ['mfg_months_ago' => 8, 'exp_months' => 30, 'quantity' => 60],
                    ['mfg_months_ago' => 3, 'exp_months' => 27, 'quantity' => 45],
                ],
            ],
            [
                'inventory_code' => 'COS-002',
                'name' => 'Nivea Soft Moisturizing Cream 200ml',
                'unit' => 'Jar',
                'unit_price' => 13500,
                'batches' => [
                    ['mfg_months_ago' => 6, 'exp_months' => 24, 'quantity' => 36],
                ],
            ],
            [
                'inventory_code' => 'COS-003',
                'name' => 'Garnier Light Complete Vitamin C Serum Cream 50ml',
                'unit' => 'Tube',
                'unit_price' => 11500,
                'batches' => [
                    ['mfg_months_ago' => 5, 'exp_months' => 24, 'quantity' => 30],
                ],
            ],
            [
                'inventory_code' => 'COS-004',
                'name' => 'Maybelline Fit Me Matte + Poreless Foundation 30ml',
                'unit' => 'Bottle',
                'unit_price' => 22000,
                'batches' => [
                    ['mfg_months_ago' => 7, 'exp_months' => 30, 'quantity' => 24],
                ],
            ],
            [
                'inventory_code' => 'COS-005',
                'name' => "L'Oreal Paris Elseve Anti-Hair Fall Shampoo 650ml",
                'unit' => 'Bottle',
                'unit_price' => 14500,
                'batches' => [
                    ['mfg_months_ago' => 4, 'exp_months' => 30, 'quantity' => 18],
                ],
            ],
            [
                'inventory_code' => 'COS-006',
                'name' => 'Biore UV Aqua Rich Watery Essence SPF50+ 50g',
                'unit' => 'Tube',
                'unit_price' => 24000,
                'batches' => [
                    ['mfg_months_ago' => 10, 'exp_in_days' => 18, 'quantity' => 12],
                ],
            ],
            [
                'inventory_code' => 'COS-007',
                'name' => 'Cetaphil Gentle Skin Cleanser 250ml',
                'unit' => 'Bottle',
                'unit_price' => 17500,
                'batches' => [
                    ['mfg_months_ago' => 6, 'exp_months' => 24, 'quantity' => 24],
                ],
            ],
            [
                'inventory_code' => 'COS-008',
                'name' => 'Senka Perfect Whip Facial Foam 120g',
                'unit' => 'Tube',
                'unit_price' => 8900,
                'batches' => [
                    ['mfg_months_ago' => 4, 'exp_months' => 30, 'quantity' => 40],
                ],
            ],
            [
                'inventory_code' => 'COS-009',
                'name' => 'Dove Beauty Bar 100g',
                'unit' => 'Bar',
                'unit_price' => 2200,
                'batches' => [
                    ['mfg_months_ago' => 5, 'exp_months' => 36, 'quantity' => 100],
                ],
            ],
            [
                'inventory_code' => 'COS-010',
                'name' => 'The Face Shop Rice Water Bright Cleansing Foam 150ml',
                'unit' => 'Tube',
                'unit_price' => 11500,
                'batches' => [
                    ['mfg_months_ago' => 5, 'exp_months' => 24, 'quantity' => 30],
                ],
            ],
            [
                'inventory_code' => 'COS-011',
                'name' => 'Sunsilk Hair Fall Solution Shampoo 330ml',
                'unit' => 'Bottle',
                'unit_price' => 6800,
                'batches' => [
                    ['mfg_months_ago' => 6, 'exp_months' => 30, 'quantity' => 36],
                ],
            ],
            [
                'inventory_code' => 'COS-012',
                'name' => 'Hada Labo Gokujyun Hydrating Lotion 170ml',
                'unit' => 'Bottle',
                'unit_price' => 19500,
                'batches' => [
                    ['mfg_months_ago' => 4, 'exp_months' => 24, 'quantity' => 18],
                ],
            ],
            [
                'inventory_code' => 'MED-001',
                'name' => 'Panadol Extra 10 Tablets',
                'unit' => 'Strip',
                'unit_price' => 1800,
                'batches' => [
                    ['mfg_months_ago' => 3, 'exp_months' => 24, 'quantity' => 200],
                    ['mfg_months_ago' => 8, 'exp_months' => 18, 'quantity' => 150],
                ],
            ],
            [
                'inventory_code' => 'MED-002',
                'name' => 'Decolgen Cold & Flu 10 Tablets',
                'unit' => 'Strip',
                'unit_price' => 1500,
                'batches' => [
                    ['mfg_months_ago' => 4, 'exp_months' => 24, 'quantity' => 150],
                ],
            ],
            [
                'inventory_code' => 'MED-003',
                'name' => 'Zyrtec Cetirizine 10mg 10 Tablets',
                'unit' => 'Strip',
                'unit_price' => 2500,
                'batches' => [
                    ['mfg_months_ago' => 10, 'exp_in_days' => 21, 'quantity' => 24],
                ],
            ],
            [
                'inventory_code' => 'MED-004',
                'name' => 'Nexium 20mg 14 Capsules',
                'unit' => 'Box',
                'unit_price' => 13500,
                'batches' => [
                    ['mfg_months_ago' => 5, 'exp_months' => 24, 'quantity' => 40],
                ],
            ],
            [
                'inventory_code' => 'MED-005',
                'name' => 'Betadine Antiseptic Solution 100ml',
                'unit' => 'Bottle',
                'unit_price' => 6000,
                'batches' => [
                    ['mfg_months_ago' => 6, 'exp_months' => 36, 'quantity' => 30],
                    ['mfg_months_ago' => 2, 'exp_months' => 33, 'quantity' => 24],
                ],
            ],
            [
                'inventory_code' => 'MED-006',
                'name' => "Strepsils Herbal Lozenges 24's",
                'unit' => 'Box',
                'unit_price' => 4500,
                'batches' => [
                    ['mfg_months_ago' => 4, 'exp_months' => 24, 'quantity' => 50],
                ],
            ],
            [
                'inventory_code' => 'MED-007',
                'name' => 'Redoxon Vitamin C 1000mg 10 Effervescent Tablets',
                'unit' => 'Tube',
                'unit_price' => 9000,
                'batches' => [
                    ['mfg_months_ago' => 3, 'exp_months' => 24, 'quantity' => 24],
                ],
            ],
            [
                'inventory_code' => 'MED-008',
                'name' => 'ORS Oral Rehydration Salts Sachet',
                'unit' => 'Sachet',
                'unit_price' => 500,
                'batches' => [
                    ['mfg_months_ago' => 3, 'exp_months' => 24, 'quantity' => 300],
                ],
            ],
            [
                'inventory_code' => 'MED-009',
                'name' => "Amoxicillin 500mg Capsules 10's",
                'unit' => 'Strip',
                'unit_price' => 3000,
                'batches' => [
                    ['mfg_months_ago' => 2, 'exp_months' => 24, 'quantity' => 100],
                ],
            ],
            [
                'inventory_code' => 'MED-010',
                'name' => "Ibuprofen 400mg Tablets 10's",
                'unit' => 'Strip',
                'unit_price' => 1500,
                'batches' => [
                    ['mfg_months_ago' => 3, 'exp_months' => 24, 'quantity' => 80],
                ],
            ],
            [
                'inventory_code' => 'MED-011',
                'name' => 'Centrum Adults Multivitamin 30 Tablets',
                'unit' => 'Bottle',
                'unit_price' => 17500,
                'batches' => [
                    ['mfg_months_ago' => 2, 'exp_months' => 24, 'quantity' => 20],
                ],
            ],
            [
                'inventory_code' => 'MED-012',
                'name' => 'Dettol Antiseptic Liquid 250ml',
                'unit' => 'Bottle',
                'unit_price' => 7000,
                'batches' => [
                    ['mfg_months_ago' => 6, 'exp_months' => 36, 'quantity' => 36],
                ],
            ],
        ];
    }
}
