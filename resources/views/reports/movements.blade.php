@extends('layouts.app', ['title' => 'Stock Movements'])

@use('App\Support\Quantity')
@use('App\Enums\TransactionType')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Stock Movements</h1>
            <p class="mt-1 text-sm text-slate-500">Every stock in, POS sale and adjustment in one log — filter by date, type or product.</p>
        </div>
        <a href="{{ route('reports.movements.export', array_filter($filters, fn ($value) => filled($value))) }}" class="btn btn-primary">Export Excel (.xlsx)</a>
    </div>

    <form method="GET" action="{{ route('reports.movements') }}" class="js-enter-submit card p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label for="movement-search" class="form-label">Search</label>
                <input id="movement-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Product, batch, reference, remarks…" class="form-input">
            </div>
            <div>
                <label for="movement-type" class="form-label">Type</label>
                <select id="movement-type" name="type" class="form-input">
                    <option value="">All types</option>
                    @foreach (TransactionType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }} ({{ $type->value }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="movement-from" class="form-label">Date from</label>
                <input id="movement-from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-input">
            </div>
            <div>
                <label for="movement-to" class="form-label">Date to</label>
                <input id="movement-to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-input">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn btn-primary">Apply Filters</button>
                <a href="{{ route('reports.movements') }}" class="btn btn-secondary">Reset</a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Movement log</h2>
            <p class="text-xs text-slate-500">{{ Quantity::format($transactions->total()) }} transaction{{ $transactions->total() === 1 ? '' : 's' }}</p>
        </div>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>Reference</th>
                        <th>Type</th>
                        <th>Product</th>
                        <th>Batch No</th>
                        <th>MFG Date</th>
                        <th>EXP Date</th>
                        <th class="text-right">In Qty</th>
                        <th class="text-right">Out Qty</th>
                        <th class="text-right">Balance Change</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $transaction)
                        @php
                            $batch = $transaction->batch;
                            $product = $batch->product;
                        @endphp
                        <tr>
                            <td class="tabular-nums">{{ $transaction->transaction_date->format('Y-m-d H:i') }}</td>
                            <td class="font-mono text-xs">
                                @if ($transaction->reference && $transaction->sale)
                                    <a href="{{ route('invoices.show', $transaction->sale) }}" class="font-semibold text-emerald-700 hover:text-emerald-800">{{ $transaction->reference }}</a>
                                @elseif ($transaction->reference)
                                    {{ $transaction->reference }}
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td><x-type-badge :type="$transaction->transaction_type" /></td>
                            <td>
                                <a href="{{ route('batches.show', $batch) }}" class="font-medium text-slate-900 hover:text-emerald-700">{{ $product->name }}</a>
                                <div class="font-mono text-xs text-slate-500">{{ $product->inventory_code }} · {{ $product->unit }}</div>
                            </td>
                            <td class="font-medium">{{ $batch->batch_no ?? '#'.$batch->id }}</td>
                            <td class="tabular-nums">{{ $batch->mfg_date->toDateString() }}</td>
                            <td class="tabular-nums">{{ $batch->exp_date->toDateString() }}</td>
                            <td class="text-right tabular-nums {{ $transaction->isInflow() ? 'font-semibold text-emerald-700' : 'text-slate-400' }}">
                                {{ Quantity::format($transaction->inQuantity()) }}
                            </td>
                            <td class="text-right tabular-nums {{ $transaction->isOutflow() ? 'font-semibold text-sky-700' : 'text-slate-400' }}">
                                {{ Quantity::format($transaction->outQuantity()) }}
                            </td>
                            <td class="text-right font-semibold tabular-nums {{ $transaction->isInflow() ? 'text-emerald-700' : 'text-rose-600' }}">
                                {{ Quantity::formatSigned($transaction->signedQuantity()) }}
                            </td>
                            <td class="max-w-xs whitespace-normal text-slate-600">{{ $transaction->remarks ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-4 py-10 text-center text-sm text-slate-500">No stock movements match the current filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transactions->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
@endsection
