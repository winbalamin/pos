@extends('layouts.app', ['title' => 'Stock In / Batches'])

@use('App\Support\Quantity')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Stock In / Batches</h1>
            <p class="mt-1 text-sm text-slate-500">Every stock receipt creates its own batch with manufacturing and expiry dates.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.inventory.export', array_filter($filters, fn ($value) => filled($value))) }}" class="btn btn-secondary">Export Excel</a>
            <a href="{{ route('batches.create') }}" class="btn btn-primary">Stock In</a>
        </div>
    </div>

    @include('batches._filters', ['action' => route('batches.index'), 'filters' => $filters, 'products' => $products])

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Batch list</h2>
            <p class="text-xs text-slate-500">{{ Quantity::format($batches->total()) }} batch{{ $batches->total() === 1 ? '' : 'es' }} found</p>
        </div>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Batch No</th>
                        <th>MFG Date</th>
                        <th>EXP Date</th>
                        <th class="text-right">In Qty</th>
                        <th class="text-right">Out Qty</th>
                        <th class="text-right">Balance</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batches as $batch)
                        <tr>
                            <td>
                                <div class="font-medium text-slate-900">{{ $batch->product->name }}</div>
                                <div class="font-mono text-xs text-slate-500">{{ $batch->product->inventory_code }} · {{ $batch->product->unit }}</div>
                            </td>
                            <td class="font-medium">{{ $batch->batch_no ?? '—' }}</td>
                            <td class="tabular-nums">{{ $batch->mfg_date->toDateString() }}</td>
                            <td class="tabular-nums">{{ $batch->exp_date->toDateString() }}</td>
                            <td class="text-right tabular-nums">{{ Quantity::format($batch->inQty()) }}</td>
                            <td class="text-right tabular-nums">{{ Quantity::format($batch->outQty()) }}</td>
                            <td class="text-right font-semibold tabular-nums {{ Quantity::compare($batch->current_balance, 0) > 0 ? 'text-slate-900' : 'text-slate-400' }}">
                                {{ Quantity::format($batch->current_balance) }}
                            </td>
                            <td>
                                <x-status-badge :status="$batch->expiryStatusValue()" :label="$batch->expiryStatusLabel()" />
                            </td>
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('batches.show', $batch) }}" class="btn btn-secondary btn-sm">View</a>
                                    <a href="{{ route('batches.edit', $batch) }}" class="btn btn-secondary btn-sm">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-10 text-center text-sm text-slate-500">
                                No batches match these filters.
                                <a href="{{ route('batches.create') }}" class="font-semibold text-emerald-700 hover:text-emerald-800">Record Stock In</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($batches->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">
                {{ $batches->links() }}
            </div>
        @endif
    </div>
@endsection
