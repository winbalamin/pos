@extends('layouts.invoice', ['title' => 'Invoice '.$sale->invoice_no])

@use('App\Support\Money')
@use('App\Support\Quantity')

@section('content')
    <div class="flex flex-col justify-between gap-6 border-b border-slate-200 pb-6 sm:flex-row sm:items-start">
        <div>
            <p class="text-2xl font-bold tracking-tight text-slate-900">{{ config('shop.name') }}</p>
            <div class="mt-2 space-y-0.5 text-sm text-slate-600">
                <p>{{ config('shop.address') }}</p>
                <p>Phone: {{ config('shop.phone') }}</p>
                @if (config('shop.email'))
                    <p>Email: {{ config('shop.email') }}</p>
                @endif
            </div>
        </div>
        <div class="text-left sm:text-right">
            <p class="text-3xl font-bold tracking-widest text-slate-900">INVOICE</p>
            <dl class="mt-3 space-y-1 text-sm">
                <div class="flex justify-between gap-6 sm:justify-end">
                    <dt class="text-slate-500">Invoice No</dt>
                    <dd class="font-semibold text-slate-900">{{ $sale->invoice_no }}</dd>
                </div>
                <div class="flex justify-between gap-6 sm:justify-end">
                    <dt class="text-slate-500">Date</dt>
                    <dd class="font-medium text-slate-900">{{ $sale->sold_at->format('Y-m-d H:i') }}</dd>
                </div>
                <div class="flex justify-between gap-6 sm:justify-end">
                    <dt class="text-slate-500">Reference</dt>
                    <dd class="font-mono text-xs text-slate-700">{{ $sale->reference }}</dd>
                </div>
            </dl>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Bill To</p>
            <p class="mt-1.5 text-base font-semibold text-slate-900">{{ $sale->customerDisplay() }}</p>
            @if ($sale->customer_phone)
                <p class="mt-0.5 text-sm text-slate-600">{{ $sale->customer_phone }}</p>
            @endif
        </div>
        <div class="sm:text-right">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Currency</p>
            <p class="mt-1.5 text-sm font-medium text-slate-700">{{ config('shop.currency') }}</p>
        </div>
    </div>

    <div class="mt-6 overflow-x-auto">
        <table class="min-w-full border border-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="border-b border-slate-200 px-3 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">#</th>
                    <th class="border-b border-slate-200 px-3 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Item</th>
                    <th class="border-b border-slate-200 px-3 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Qty</th>
                    <th class="border-b border-slate-200 px-3 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Unit Price</th>
                    <th class="border-b border-slate-200 px-3 py-2.5 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($sale->items as $index => $item)
                    <tr>
                        <td class="px-3 py-3 align-top text-slate-500">{{ $index + 1 }}</td>
                        <td class="px-3 py-3 align-top">
                            <p class="font-medium text-slate-900">{{ $item->product_name }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                Batch {{ $item->batch_no ?? '#'.$item->batch_id }}
                                · MFG {{ $item->mfg_date->toDateString() }}
                                · EXP {{ $item->exp_date->toDateString() }}
                            </p>
                        </td>
                        <td class="px-3 py-3 text-right align-top tabular-nums text-slate-700">
                            {{ Quantity::format($item->quantity) }} {{ $item->unit }}
                        </td>
                        <td class="px-3 py-3 text-right align-top tabular-nums text-slate-700">{{ Money::format($item->unit_price) }}</td>
                        <td class="px-3 py-3 text-right align-top font-semibold tabular-nums text-slate-900">{{ Money::format($item->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="border-t border-slate-200 bg-slate-50">
                <tr>
                    <td colspan="2" class="px-3 py-3 text-right text-sm font-medium text-slate-600">Total Quantity</td>
                    <td class="px-3 py-3 text-right font-semibold tabular-nums text-slate-900">{{ Quantity::format($sale->items->sum(fn ($item) => (float) $item->quantity)) }}</td>
                    <td class="px-3 py-3 text-right text-sm font-medium text-slate-600">Total</td>
                    <td class="px-3 py-3 text-right text-lg font-bold tabular-nums text-slate-900">{{ Money::format($sale->total_amount) }} {{ config('shop.currency') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    @if ($sale->remarks)
        <div class="mt-6 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Remarks</p>
            <p class="mt-1 text-sm text-slate-700">{{ $sale->remarks }}</p>
        </div>
    @endif

    <div class="mt-10 flex flex-col justify-between gap-6 border-t border-slate-200 pt-6 text-sm text-slate-500 sm:flex-row">
        <p class="max-w-md">{{ config('shop.invoice_footer') }}</p>
        <div class="sm:text-right">
            <div class="mt-8 border-t border-slate-400 pt-1 text-center text-xs text-slate-500 sm:ml-auto sm:w-48">Authorized Signature</div>
        </div>
    </div>
@endsection
