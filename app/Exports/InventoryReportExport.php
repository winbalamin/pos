<?php

namespace App\Exports;

use App\Models\ProductBatch;
use App\Queries\InventoryReportQuery;
use App\Support\SpreadsheetExporter;
use Generator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class InventoryReportExport
{
    public function __construct(private InventoryReportQuery $query) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function download(array $filters, SpreadsheetExporter $exporter): BinaryFileResponse
    {
        $batches = $this->query->build($filters)->lazy(500);

        $rows = (function () use ($batches): Generator {
            foreach ($batches as $batch) {
                /** @var ProductBatch $batch */
                yield [
                    $batch->product->inventory_code,
                    $batch->product->name,
                    $batch->product->unit,
                    $batch->batch_no ?? '',
                    $batch->mfg_date->toDateString(),
                    $batch->exp_date->toDateString(),
                    (float) $batch->inQty(),
                    (float) $batch->outQty(),
                    (float) $batch->current_balance,
                    $batch->expiryStatusLabel(),
                ];
            }
        })();

        $headings = [
            'Inventory Code',
            'Product Name',
            'Unit',
            'Batch No',
            'Manufacturing Date',
            'Expire Date',
            'In Qty',
            'Out Qty',
            'Balance',
            'Expiry Status',
        ];

        return $exporter->download(
            'inventory-report-'.now()->format('Ymd-His').'.xlsx',
            $headings,
            $rows,
        );
    }
}
