<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaleFilterRequest;
use App\Models\Sale;
use App\Support\SearchTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(SaleFilterRequest $request): View
    {
        $filters = $request->filters();
        $pattern = SearchTerm::pattern($filters['search']);

        $sales = Sale::query()
            ->withCount('items')
            ->when($pattern, function (Builder $query) use ($pattern): void {
                $query->where(function (Builder $query) use ($pattern): void {
                    $query->where('invoice_no', 'ilike', $pattern)
                        ->orWhere('reference', 'ilike', $pattern)
                        ->orWhere('customer_name', 'ilike', $pattern)
                        ->orWhere('customer_phone', 'ilike', $pattern);
                });
            })
            ->when($filters['date_from'], fn (Builder $query, string $date) => $query->whereDate('sold_at', '>=', $date))
            ->when($filters['date_to'], fn (Builder $query, string $date) => $query->whereDate('sold_at', '<=', $date))
            ->orderByDesc('sold_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('invoices.index', compact('sales', 'filters'));
    }

    public function show(Sale $sale): View
    {
        $sale->load(['items' => fn ($query) => $query->orderBy('id')]);

        return view('invoices.show', compact('sale'));
    }
}
