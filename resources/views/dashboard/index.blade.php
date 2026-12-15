@extends('layouts.app', ['title' => 'Dashboard'])

@use('App\Support\Quantity')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Dashboard</h1>
            <p class="mt-1 text-sm text-slate-500">Stock position by batch, expiry alerts and recent movements.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('products.create') }}" class="btn btn-secondary">Add Product</a>
            <a href="{{ route('batches.create') }}" class="btn btn-secondary">Stock In</a>
            <a href="{{ route('pos.index') }}" class="btn btn-primary">New Sale</a>
        </div>
    </div>

    @if ($stats['products'] === 0)
        <div class="card p-8 text-center">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                </svg>
            </span>
            <h2 class="mt-4 text-lg font-semibold text-slate-900">Start by adding your first product</h2>
            <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">Create the product master, record your first Stock In batch, then start selling from the POS screen.</p>
            <div class="mt-5 flex flex-wrap justify-center gap-2">
                <a href="{{ route('products.create') }}" class="btn btn-primary">Add Product</a>
                <a href="{{ route('batches.create') }}" class="btn btn-secondary">Record Stock In</a>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total stock balance</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">{{ $stats['total_balance'] }}</p>
                <p class="mt-1 text-xs text-slate-500">Across {{ Quantity::format($stats['batches_in_stock']) }} batches with stock</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Products</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">{{ Quantity::format($stats['products']) }}</p>
                <p class="mt-1 text-xs text-slate-500">Active inventory codes</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Expiring soon</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">{{ Quantity::format($stats['expiring_soon']) }}</p>
                <p class="mt-1 text-xs text-slate-500">Batches with stock expiring within 30 days</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-rose-700">Expired</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">{{ Quantity::format($stats['expired']) }}</p>
                <p class="mt-1 text-xs text-slate-500">Batches with stock already expired</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
            <section class="card xl:col-span-3">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Expiry watchlist</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Batches with stock that are expired or expire within 30 days.</p>
                    </div>
                    <a href="{{ route('reports.inventory', ['expiry' => 'expiring']) }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">View report →</a>
                </div>

                <div class="overflow-x-auto">
                    @if ($expiringBatches->isEmpty())
                        <p class="px-5 py-8 text-center text-sm text-slate-500">No batches are expiring soon. Stock is in good shape.</p>
                    @else
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Batch</th>
                                    <th>Expire Date</th>
                                    <th class="text-right">Balance</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($expiringBatches as $batch)
                                    <tr>
                                        <td>
                                            <a href="{{ route('batches.show', $batch) }}" class="font-medium text-slate-900 hover:text-emerald-700">{{ $batch->product->name }}</a>
                                            <div class="text-xs text-slate-500">{{ $batch->product->inventory_code }}</div>
                                        </td>
                                        <td>{{ $batch->displayName() }}</td>
                                        <td class="tabular-nums">{{ $batch->exp_date->toDateString() }}</td>
                                        <td class="text-right font-semibold tabular-nums">{{ Quantity::format($batch->current_balance) }} <span class="text-xs font-normal text-slate-500">{{ $batch->product->unit }}</span></td>
                                        <td>
                                            <x-status-badge :status="$batch->expiryStatusValue()" :label="$batch->expiryStatusLabel()" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </section>

            <section class="card xl:col-span-2">
                <div class="card-header">
                    <h2 class="card-title">Recent stock movements</h2>
                    <a href="{{ route('reports.movements') }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">View all →</a>
                </div>

                @if ($recentTransactions->isEmpty())
                    <p class="px-5 py-8 text-center text-sm text-slate-500">No stock movements yet.</p>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($recentTransactions as $transaction)
                            @php
                                $product = $transaction->batch->product;
                            @endphp
                            <li class="flex items-start justify-between gap-3 px-5 py-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="truncate text-sm font-medium text-slate-900">{{ $product->name }}</p>
                                        <x-type-badge :type="$transaction->transaction_type" />
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $product->inventory_code }} · Batch {{ $transaction->batch->displayName() }}
                                        @if ($transaction->reference)
                                            · {{ $transaction->reference }}
                                        @endif
                                    </p>
                                    <p class="mt-0.5 text-xs text-slate-400">{{ $transaction->transaction_date->format('Y-m-d H:i') }}</p>
                                </div>
                                <div class="shrink-0 text-right text-sm font-semibold tabular-nums {{ $transaction->isInflow() ? 'text-emerald-700' : 'text-rose-600' }}">
                                    {{ Quantity::formatSigned($transaction->signedQuantity()) }}
                                    <span class="block text-xs font-normal text-slate-500">{{ $product->unit }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    @endif
@endsection
