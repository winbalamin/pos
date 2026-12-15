<?php

namespace App\Exports;

use App\Models\StockTransaction;
use App\Queries\StockMovementQuery;
use App\Support\SpreadsheetExporter;
use Generator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class StockMovementExport
{
    public function __construct(private StockMovementQuery $query) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function download(array $filters, SpreadsheetExporter $exporter): BinaryFileResponse
    {
        $transactions = $this->query->build($filters)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->lazy(500);

        $rows = (function () use ($transactions): Generator {
            foreach ($transactions as $transaction) {
                /** @var StockTransaction $transaction */
                $batch = $transaction->batch;
                $product = $batch->product;

                yield [
                    $transaction->reference ?? '',
                    $transaction->transaction_date->format('Y-m-d H:i'),
                    $transaction->transaction_type->label(),
                    $product->inventory_code,
                    $product->name,
                    $product->unit,
                    $batch->batch_no ?? '#'.$batch->id,
                    $batch->mfg_date->toDateString(),
                    $batch->exp_date->toDateString(),
                    (float) $transaction->inQuantity(),
                    (float) $transaction->outQuantity(),
                    $transaction->remarks ?? '',
                ];
            }
        })();

        $headings = [
            'Reference',
            'Date & Time',
            'Type',
            'Inventory Code',
            'Product Name',
            'Unit',
            'Batch No',
            'Manufacturing Date',
            'Expire Date',
            'In Qty',
            'Out Qty',
            'Remarks',
        ];

        return $exporter->download(
            'stock-movements-'.now()->format('Ymd-His').'.xlsx',
            $headings,
            $rows,
        );
    }
}
