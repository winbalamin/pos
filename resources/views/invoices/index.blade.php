@extends('layouts.app', ['title' => 'Invoices'])

@use('App\Support\Money')
@use('App\Support\Quantity')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Invoices</h1>
            <p class="mt-1 text-sm text-slate-500">Every confirmed POS sale creates an invoice you can view, print or save as PDF.</p>
        </div>
        <a href="{{ route('pos.index') }}" class="btn btn-primary">New Sale</a>
    </div>

    <form method="GET" action="{{ route('invoices.index') }}" class="js-enter-submit card p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="invoice-search" class="form-label">Search</label>
                <input id="invoice-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Invoice no, reference, customer…" class="form-input">
            </div>
            <div>
                <label for="invoice-from" class="form-label">Date from</label>
                <input id="invoice-from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-input">
            </div>
            <div>
                <label for="invoice-to" class="form-label">Date to</label>
                <input id="invoice-to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-input">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn btn-primary">Apply Filters</button>
                <a href="{{ route('invoices.index') }}" class="btn btn-secondary">Reset</a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Invoice list</h2>
            <p class="text-xs text-slate-500">{{ Quantity::format($sales->total()) }} invoice{{ $sales->total() === 1 ? '' : 's' }}</p>
        </div>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Invoice No</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th class="text-right">Items</th>
                        <th class="text-right">Total</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sales as $sale)
                        <tr>
                            <td class="font-mono text-xs font-semibold text-slate-900">{{ $sale->invoice_no }}</td>
                            <td class="tabular-nums">{{ $sale->sold_at->format('Y-m-d H:i') }}</td>
                            <td>
                                <div class="font-medium text-slate-900">{{ $sale->customerDisplay() }}</div>
                                @if ($sale->customer_phone)
                                    <div class="text-xs text-slate-500">{{ $sale->customer_phone }}</div>
                                @endif
                            </td>
                            <td class="text-right tabular-nums">{{ Quantity::format($sale->items_count) }}</td>
                            <td class="text-right font-semibold tabular-nums text-slate-900">{{ Money::format($sale->total_amount) }} <span class="text-xs font-normal text-slate-500">{{ config('shop.currency') }}</span></td>
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('invoices.show', $sale) }}" class="btn btn-secondary btn-sm">View / Print</a>
                                    <a href="{{ route('invoices.edit', $sale) }}" class="btn btn-secondary btn-sm">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                No invoices match the current filters.
                                <a href="{{ route('pos.index') }}" class="font-semibold text-emerald-700 hover:text-emerald-800">Create a sale</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($sales->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">
                {{ $sales->links() }}
            </div>
        @endif
    </div>
@endsection
