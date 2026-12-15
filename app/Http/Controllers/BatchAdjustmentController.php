<?php

namespace App\Http\Controllers;

use App\Actions\Stock\AdjustStockAction;
use App\Exceptions\InsufficientStockException;
use App\Http\Requests\StoreStockAdjustmentRequest;
use App\Models\ProductBatch;
use App\Support\Quantity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class BatchAdjustmentController extends Controller
{
    public function store(StoreStockAdjustmentRequest $request, ProductBatch $batch, AdjustStockAction $adjustStock): RedirectResponse
    {
        try {
            $adjustStock->handle($batch, $request->validated('quantity'), $request->validated('remarks'));
        } catch (InsufficientStockException $exception) {
            throw ValidationException::withMessages(['quantity' => $exception->getMessage()]);
        }

        return redirect()
            ->route('batches.show', $batch)
            ->with('success', 'Stock adjusted by '.Quantity::formatSigned($request->validated('quantity')).'.');
    }
}
