@extends('layouts.app', ['title' => 'Batch '.$batch->displayName()])

@use('App\Support\Quantity')

@section('content')
    <div>
        <a href="{{ route('batches.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">← Back to batches</a>
        <div class="mt-2 flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $batch->product->name }}</h1>
                    <x-status-badge :status="$batch->expiryStatusValue()" :label="$batch->expiryStatusLabel()" />
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    <span class="font-mono">{{ $batch->product->inventory_code }}</span> · Batch {{ $batch->displayName() }} · Unit: {{ $batch->product->unit }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('batches.index') }}" class="btn btn-secondary">All Batches</a>
                <a href="{{ route('batches.edit', $batch) }}" class="btn btn-secondary">Edit Batch</a>
                <a href="{{ route('batches.create', ['product_id' => $batch->product_id]) }}" class="btn btn-primary">Stock In Again</a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div class="card p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">In Qty</p>
                    <p class="mt-1.5 text-2xl font-semibold tabular-nums text-emerald-700">{{ Quantity::format($batch->inQty()) }}</p>
                </div>
                <div class="card p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Out Qty</p>
                    <p class="mt-1.5 text-2xl font-semibold tabular-nums text-sky-700">{{ Quantity::format($batch->outQty()) }}</p>
                </div>
                <div class="card p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Current Balance</p>
                    <p class="mt-1.5 text-2xl font-semibold tabular-nums text-slate-900">{{ Quantity::format($batch->current_balance) }}</p>
                </div>
                <div class="card p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Initial Qty</p>
                    <p class="mt-1.5 text-2xl font-semibold tabular-nums text-slate-700">{{ Quantity::format($batch->initial_qty) }}</p>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Batch movements</h2>
                        <p class="mt-0.5 text-xs text-slate-500">IN, POS sales and adjustments for this batch only.</p>
                    </div>
                    <p class="text-xs text-slate-500">{{ Quantity::format($transactions->total()) }} transaction{{ $transactions->total() === 1 ? '' : 's' }}</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date &amp; Time</th>
                                <th>Type</th>
                                <th>Reference</th>
                                <th class="text-right">In Qty</th>
                                <th class="text-right">Out Qty</th>
                                <th class="text-right">Balance Change</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($transactions as $transaction)
                                <tr>
                                    <td class="tabular-nums">{{ $transaction->transaction_date->format('Y-m-d H:i') }}</td>
                                    <td><x-type-badge :type="$transaction->transaction_type" /></td>
                                    <td class="font-mono text-xs">{{ $transaction->reference ?? '—' }}</td>
                                    <td class="text-right tabular-nums {{ Quantity::compare($transaction->inQuantity(), 0) > 0 ? 'font-semibold text-emerald-700' : 'text-slate-400' }}">
                                        {{ Quantity::format($transaction->inQuantity()) }}
                                    </td>
                                    <td class="text-right tabular-nums {{ Quantity::compare($transaction->outQuantity(), 0) > 0 ? 'font-semibold text-sky-700' : 'text-slate-400' }}">
                                        {{ Quantity::format($transaction->outQuantity()) }}
                                    </td>
                                    <td class="text-right font-semibold tabular-nums {{ $transaction->isInflow() ? 'text-emerald-700' : 'text-rose-600' }}">
                                        {{ Quantity::formatSigned($transaction->signedQuantity()) }}
                                    </td>
                                    <td class="max-w-xs truncate whitespace-normal text-slate-600">{{ $transaction->remarks ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-500">No transactions recorded for this batch.</td>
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
        </div>

        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Batch details</h2>
                </div>
                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="flex items-center justify-between gap-3 px-5 py-3">
                        <dt class="text-slate-500">Batch No</dt>
                        <dd class="font-medium text-slate-900">{{ $batch->batch_no ?? '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 px-5 py-3">
                        <dt class="text-slate-500">Manufacturing Date</dt>
                        <dd class="font-medium tabular-nums text-slate-900">{{ $batch->mfg_date->toDateString() }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 px-5 py-3">
                        <dt class="text-slate-500">Expire Date</dt>
                        <dd class="font-medium tabular-nums text-slate-900">{{ $batch->exp_date->toDateString() }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 px-5 py-3">
                        <dt class="text-slate-500">Expiry status</dt>
                        <dd><x-status-badge :status="$batch->expiryStatusValue()" :label="$batch->expiryStatusLabel()" /></dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 px-5 py-3">
                        <dt class="text-slate-500">Stock In date</dt>
                        <dd class="tabular-nums text-slate-700">{{ $batch->created_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Adjust stock</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Correct this batch after a count or damage.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('batches.adjustments.store', $batch) }}" class="space-y-4 p-5" novalidate>
                    @csrf
                    <div>
                        <label for="adjustment-quantity" class="form-label">Quantity change</label>
                        <input id="adjustment-quantity" name="quantity" type="number" step="1" value="{{ old('quantity') }}" required class="form-input" placeholder="e.g. -2 or 3" autocomplete="off">
                        <p class="form-hint">Positive adds stock, negative deducts. Balance can never go below zero.</p>
                        @error('quantity')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="adjustment-remarks" class="form-label">Reason</label>
                        <textarea id="adjustment-remarks" name="remarks" rows="2" required maxlength="500" class="form-input" placeholder="e.g. Damaged cans found during stock count">{{ old('remarks') }}</textarea>
                        @error('remarks')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-secondary w-full">Apply Adjustment</button>
                </form>
            </div>
        </div>
    </div>
@endsection
