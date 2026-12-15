<?php

namespace App\Http\Controllers;

use App\Exports\InventoryReportExport;
use App\Exports\StockMovementExport;
use App\Http\Requests\InventoryFilterRequest;
use App\Http\Requests\StockMovementFilterRequest;
use App\Models\Product;
use App\Queries\InventoryReportQuery;
use App\Queries\StockMovementQuery;
use App\Support\Quantity;
use App\Support\SpreadsheetExporter;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function inventory(InventoryFilterRequest $request, InventoryReportQuery $reportQuery): View
    {
        $filters = $request->filters();

        $filteredBatches = $reportQuery->build($filters)->get();

        $summaryRows = $filteredBatches
            ->groupBy('product_id')
            ->map(function (Collection $batches): array {
                $inQty = '0.00';
                $outQty = '0.00';
                $balance = '0.00';

                foreach ($batches as $batch) {
                    $inQty = Quantity::add($inQty, $batch->inQty());
                    $outQty = Quantity::add($outQty, $batch->outQty());
                    $balance = Quantity::add($balance, $batch->current_balance);
                }

                return [
                    'product' => $batches->first()->product,
                    'batches_count' => $batches->count(),
                    'in_qty' => $inQty,
                    'out_qty' => $outQty,
                    'balance' => $balance,
                ];
            })
            ->sortBy(fn (array $row): string => $row['product']->inventory_code)
            ->values();

        $totals = [
            'products' => $summaryRows->count(),
            'batches' => $summaryRows->sum('batches_count'),
            'in_qty' => $summaryRows->reduce(fn (string $carry, array $row): string => Quantity::add($carry, $row['in_qty']), '0.00'),
            'out_qty' => $summaryRows->reduce(fn (string $carry, array $row): string => Quantity::add($carry, $row['out_qty']), '0.00'),
            'balance' => $summaryRows->reduce(fn (string $carry, array $row): string => Quantity::add($carry, $row['balance']), '0.00'),
        ];

        $batches = $reportQuery->build($filters)
            ->paginate(20)
            ->withQueryString();

        $products = Product::query()
            ->orderBy('inventory_code')
            ->get(['id', 'inventory_code', 'name']);

        return view('reports.inventory', compact('filters', 'summaryRows', 'batches', 'totals', 'products'));
    }

    public function exportInventory(
        InventoryFilterRequest $request,
        InventoryReportExport $export,
        SpreadsheetExporter $exporter,
    ): BinaryFileResponse {
        return $export->download($request->filters(), $exporter);
    }

    public function movements(StockMovementFilterRequest $request, StockMovementQuery $movementQuery): View
    {
        $filters = $request->filters();

        $transactions = $movementQuery->build($filters)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('reports.movements', compact('filters', 'transactions'));
    }

    public function exportMovements(
        StockMovementFilterRequest $request,
        StockMovementExport $export,
        SpreadsheetExporter $exporter,
    ): BinaryFileResponse {
        return $export->download($request->filters(), $exporter);
    }
}
