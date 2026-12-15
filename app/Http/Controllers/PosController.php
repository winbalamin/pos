<?php

namespace App\Http\Controllers;

use App\Actions\Stock\RecordPosSaleAction;
use App\Exceptions\InsufficientStockException;
use App\Http\Requests\StorePosSaleRequest;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Support\Money;
use App\Support\Quantity;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Js;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(): View
    {
        $products = Product::query()
            ->with(['batches' => function (HasMany $query): void {
                $query->inStock()->orderBy('exp_date')->orderBy('id');
            }])
            ->orderBy('inventory_code')
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'code' => $product->inventory_code,
                'name' => $product->name,
                'unit' => $product->unit,
                'unit_price' => (float) $product->unit_price,
                'unit_price_display' => Money::format($product->unit_price),
                'total_balance' => round($product->batches->sum(fn (ProductBatch $batch): float => (float) $batch->current_balance), 2),
                'batches' => $product->batches->map(fn (ProductBatch $batch): array => [
                    'id' => $batch->id,
                    'batch_no' => $batch->displayName(),
                    'mfg_date' => $batch->mfg_date->toDateString(),
                    'exp_date' => $batch->exp_date->toDateString(),
                    'balance' => (float) $batch->current_balance,
                    'balance_display' => Quantity::format($batch->current_balance),
                    'status' => $batch->expiryStatusValue(),
                    'status_label' => $batch->expiryStatusLabel(),
                ])->values()->all(),
            ])
            ->values();

        $posData = Js::from([
            'products' => $products,
            'storeUrl' => route('pos.sales.store'),
            'currency' => config('shop.currency'),
        ]);

        return view('pos.index', compact('posData'));
    }

    public function store(StorePosSaleRequest $request, RecordPosSaleAction $recordSale): JsonResponse|RedirectResponse
    {
        try {
            $sale = $recordSale->handle(
                $request->validated('lines'),
                $request->validated('customer_name'),
                $request->validated('customer_phone'),
                $request->validated('remarks'),
            );
        } catch (InsufficientStockException $exception) {
            throw ValidationException::withMessages(['lines' => $exception->getMessage()]);
        }

        $message = "Sale {$sale->reference} recorded. Invoice {$sale->invoice_no} is ready.";
        $redirect = route('invoices.show', $sale);

        if ($request->expectsJson()) {
            session()->flash('success', $message);

            return response()->json([
                'reference' => $sale->reference,
                'invoice_no' => $sale->invoice_no,
                'redirect' => $redirect,
            ]);
        }

        return redirect()->to($redirect)->with('success', $message);
    }
}
