<?php

namespace App\Http\Controllers;

use App\Actions\Stock\ReceiveStockAction;
use App\Http\Requests\InventoryFilterRequest;
use App\Http\Requests\StoreBatchRequest;
use App\Http\Requests\UpdateBatchRequest;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Queries\InventoryReportQuery;
use App\Support\Quantity;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BatchController extends Controller
{
    public function index(InventoryFilterRequest $request, InventoryReportQuery $reportQuery): View
    {
        $filters = $request->filters();

        $batches = $reportQuery->build($filters)
            ->paginate(15)
            ->withQueryString();

        $products = Product::query()
            ->orderBy('inventory_code')
            ->get(['id', 'inventory_code', 'name']);

        return view('batches.index', compact('batches', 'filters', 'products'));
    }

    public function create(Request $request): View
    {
        $products = Product::query()
            ->orderBy('inventory_code')
            ->get(['id', 'inventory_code', 'name', 'unit']);

        $selectedProductId = $request->integer('product_id') ?: null;

        return view('batches.create', compact('products', 'selectedProductId'));
    }

    public function edit(ProductBatch $batch): View
    {
        $batch->load('product');

        return view('batches.edit', compact('batch'));
    }

    public function update(UpdateBatchRequest $request, ProductBatch $batch): RedirectResponse
    {
        try {
            $batch->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'batch_no' => 'This batch number already exists for the selected product.',
            ]);
        }

        $batch->load('product');

        return redirect()
            ->route('batches.show', $batch)
            ->with('success', "Batch {$batch->displayName()} for {$batch->product->name} was updated.");
    }

    public function store(StoreBatchRequest $request, ReceiveStockAction $receiveStock): RedirectResponse
    {
        $batch = $receiveStock->handle($request->validated());

        return redirect()
            ->route('batches.show', $batch)
            ->with('success', sprintf(
                'Stock in recorded for %s %s — batch %s now holds %s %s.',
                $batch->product->inventory_code,
                $batch->product->name,
                $batch->displayName(),
                Quantity::format($batch->current_balance),
                $batch->product->unit,
            ));
    }

    public function show(ProductBatch $batch): View
    {
        $batch = ProductBatch::query()
            ->with('product')
            ->withStockTotals()
            ->findOrFail($batch->id);

        $transactions = $batch->transactions()
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(15);

        return view('batches.show', compact('batch', 'transactions'));
    }
}
