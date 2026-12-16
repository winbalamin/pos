@extends('layouts.app', ['title' => 'Edit Invoice '.$sale->invoice_no])

@use('App\Support\Money')

@section('content')
    <div>
        <a href="{{ route('invoices.show', $sale) }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">← Back to invoice</a>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">Edit Invoice {{ $sale->invoice_no }}</h1>
        <p class="mt-1 text-sm text-slate-500">
            {{ $sale->sold_at->format('Y-m-d H:i') }} · Reference {{ $sale->reference }}
        </p>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Invoice details</h2>
            <a href="{{ route('invoices.show', $sale) }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">View invoice →</a>
        </div>

        <form method="POST" action="{{ route('invoices.update', $sale) }}" class="space-y-6 p-5 sm:p-6" novalidate>
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="customer_name" class="form-label">Customer Name <span class="font-normal text-slate-400">(optional)</span></label>
                    <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name', $sale->customer_name) }}" maxlength="255" class="form-input" placeholder="e.g. Daw Mya" autocomplete="off">
                    @error('customer_name')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="customer_phone" class="form-label">Phone <span class="font-normal text-slate-400">(optional)</span></label>
                    <input id="customer_phone" name="customer_phone" type="text" value="{{ old('customer_phone', $sale->customer_phone) }}" maxlength="50" class="form-input" placeholder="09-xxx-xxx-xxx" autocomplete="off">
                    @error('customer_phone')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="remarks" class="form-label">Remarks <span class="font-normal text-slate-400">(optional)</span></label>
                <textarea id="remarks" name="remarks" rows="2" maxlength="500" class="form-input" placeholder="Any note for the invoice">{{ old('remarks', $sale->remarks) }}</textarea>
                @error('remarks')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <h3 class="text-sm font-semibold text-slate-900">Items</h3>
                <p class="mt-1 text-xs text-slate-500">
                    Edit the quantity or unit price. Changing a quantity adjusts the linked batch stock and OUT_POS transaction automatically. Lines cannot be added or removed here.
                </p>

                <div class="mt-3 overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product / Batch</th>
                                <th class="text-right">Quantity</th>
                                <th class="text-right">Unit Price ({{ config('shop.currency') }})</th>
                                <th class="text-right">Line Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sale->items as $item)
                                <tr data-line-row>
                                    <td class="whitespace-normal">
                                        <div class="font-medium text-slate-900">{{ $item->product_name }}</div>
                                        <div class="text-xs text-slate-500">
                                            Batch {{ $item->batch_no ?? '#'.$item->batch_id }}
                                            · MFG {{ $item->mfg_date->toDateString() }}
                                            · EXP {{ $item->exp_date->toDateString() }}
                                        </div>
                                    </td>
                                    <td class="text-right align-top">
                                        <label for="item-qty-{{ $item->id }}" class="sr-only">Quantity</label>
                                        <input id="item-qty-{{ $item->id }}" name="items[{{ $item->id }}][quantity]" type="number" value="{{ old('items.'.$item->id.'.quantity', (float) $item->quantity) }}" step="1" min="1" inputmode="decimal" class="form-input js-line-qty ml-auto w-28 text-right" autocomplete="off">
                                        <p class="mt-1 text-xs text-slate-500">{{ $item->unit }}</p>
                                        @error('items.'.$item->id.'.quantity')
                                            <p class="form-error">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td class="text-right align-top">
                                        <label for="item-price-{{ $item->id }}" class="sr-only">Unit Price</label>
                                        <input id="item-price-{{ $item->id }}" name="items[{{ $item->id }}][unit_price]" type="number" value="{{ old('items.'.$item->id.'.unit_price', (float) $item->unit_price) }}" step="1" min="0" inputmode="decimal" class="form-input js-line-price ml-auto w-36 text-right" autocomplete="off">
                                        @error('items.'.$item->id.'.unit_price')
                                            <p class="form-error">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td class="text-right align-top font-semibold tabular-nums text-slate-900" data-line-total>{{ Money::format($item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-right">New Total</td>
                                <td id="invoice-edit-total" class="text-right text-lg font-bold tabular-nums">{{ Money::format($sale->total_amount) }} {{ config('shop.currency') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="btn btn-primary">Update Invoice</button>
                <a href="{{ route('invoices.show', $sale) }}" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const currency = @json(config('shop.currency'));
            const rows = Array.from(document.querySelectorAll('[data-line-row]'));
            const totalEl = document.getElementById('invoice-edit-total');
            const formatMoney = (value) =>
                `${(Number(value) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${currency}`;
            const round2 = (value) => Math.round((Number(value) + Number.EPSILON) * 100) / 100;

            const recalculate = () => {
                let total = 0;

                rows.forEach((row) => {
                    const quantity = Number(row.querySelector('.js-line-qty').value) || 0;
                    const price = Number(row.querySelector('.js-line-price').value) || 0;
                    const lineTotal = round2(quantity * price);

                    row.querySelector('[data-line-total]').textContent = formatMoney(lineTotal);
                    total += lineTotal;
                });

                totalEl.textContent = formatMoney(round2(total));
            };

            rows.forEach((row) => {
                row.querySelector('.js-line-qty').addEventListener('input', recalculate);
                row.querySelector('.js-line-price').addEventListener('input', recalculate);
            });
        })();
    </script>
@endpush
