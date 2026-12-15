@extends('layouts.app', ['title' => 'Stock Balance'])

@use('App\Support\Quantity')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Stock Balance</h1>
            <p class="mt-1 text-sm text-slate-500">Product totals and batch-level In / Out / Balance. Filter by manufacturing date, expiry date or expiry status.</p>
        </div>
        <a href="{{ route('reports.inventory.export', array_filter($filters, fn ($value) => filled($value))) }}" class="btn btn-primary">Export Excel (.xlsx)</a>
    </div>

    @include('batches._filters', ['action' => route('reports.inventory'), 'filters' => $filters, 'products' => $products])

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Products</p>
            <p class="mt-1.5 text-2xl font-semibold tabular-nums text-slate-900">{{ Quantity::format($totals['products']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Batches</p>
            <p class="mt-1.5 text-2xl font-semibold tabular-nums text-slate-900">{{ Quantity::format($totals['batches']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total In / Out</p>
            <p class="mt-1.5 text-2xl font-semibold tabular-nums text-slate-900">
                <span class="text-emerald-700">{{ Quantity::format($totals['in_qty']) }}</span>
                <span class="text-slate-300">/</span>
                <span class="text-sky-700">{{ Quantity::format($totals['out_qty']) }}</span>
            </p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Balance</p>
            <p class="mt-1.5 text-2xl font-semibold tabular-nums text-slate-900">{{ Quantity::format($totals['balance']) }}</p>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Product Summary</h2>
                <p class="mt-0.5 text-xs text-slate-500">Total balance per product across the batches that match the filters.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Inventory Code</th>
                        <th>Product Name</th>
                        <th>Unit</th>
                        <th class="text-right">Batches</th>
                        <th class="text-right">In Qty</th>
                        <th class="text-right">Out Qty</th>
                        <th class="text-right">Total Balance</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($summaryRows as $row)
                        <tr>
                            <td class="font-mono text-xs font-semibold text-slate-900">{{ $row['product']->inventory_code }}</td>
                            <td class="font-medium text-slate-900">{{ $row['product']->name }}</td>
                            <td>{{ $row['product']->unit }}</td>
                            <td class="text-right tabular-nums">{{ Quantity::format($row['batches_count']) }}</td>
                            <td class="text-right tabular-nums">{{ Quantity::format($row['in_qty']) }}</td>
                            <td class="text-right tabular-nums">{{ Quantity::format($row['out_qty']) }}</td>
                            <td class="text-right font-semibold tabular-nums text-slate-900">{{ Quantity::format($row['balance']) }}</td>
                            <td class="text-right">
                                <a href="{{ route('batches.index', ['search' => $row['product']->inventory_code]) }}" class="btn btn-secondary btn-sm">View Batches</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">No stock matches the current filters.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($summaryRows->isNotEmpty())
                    <tfoot>
                        <tr>
                            <td colspan="3">Total</td>
                            <td class="text-right tabular-nums">{{ Quantity::format($totals['batches']) }}</td>
                            <td class="text-right tabular-nums">{{ Quantity::format($totals['in_qty']) }}</td>
                            <td class="text-right tabular-nums">{{ Quantity::format($totals['out_qty']) }}</td>
                            <td class="text-right tabular-nums">{{ Quantity::format($totals['balance']) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Batch Details</h2>
                <p class="mt-0.5 text-xs text-slate-500">In / Out / Balance for every batch that matches the filters.</p>
            </div>
            <p class="text-xs text-slate-500">{{ Quantity::format($batches->total()) }} batch{{ $batches->total() === 1 ? '' : 'es' }}</p>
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
                            <td><x-status-badge :status="$batch->expiryStatusValue()" :label="$batch->expiryStatusLabel()" /></td>
                            <td class="text-right">
                                <a href="{{ route('batches.show', $batch) }}" class="btn btn-secondary btn-sm">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-10 text-center text-sm text-slate-500">No batches match the current filters.</td>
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
