@extends('layouts.app', ['title' => 'POS — New Sale'])

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">POS — New Sale</h1>
            <p class="mt-1 text-sm text-slate-500">Product → Batch → Quantity → Confirm Sale. Stock is deducted only from the batch you choose — never automatic FIFO.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.movements', ['type' => 'OUT_POS']) }}" class="btn btn-secondary">POS Sales Log</a>
            <a href="{{ route('invoices.index') }}" class="btn btn-secondary">Invoices</a>
        </div>
    </div>

    <div id="pos-app" class="grid grid-cols-1 items-start gap-6 xl:grid-cols-5">
        <section class="space-y-6 xl:col-span-3">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">1. Choose Product</h2>
                    <span class="text-xs text-slate-500">Search by code or name</span>
                </div>
                <div class="p-4">
                    <label for="pos-product-search" class="sr-only">Search products</label>
                    <input id="pos-product-search" type="search" class="form-input" placeholder="Search product code or name…" autocomplete="off">

                    <p id="pos-product-empty" class="mt-4 hidden rounded-lg border border-dashed border-slate-200 px-4 py-6 text-center text-sm text-slate-500">
                        No products match your search.
                    </p>

                    <div id="pos-product-list" class="mt-3 grid max-h-80 grid-cols-1 gap-2 overflow-y-auto pr-1 sm:grid-cols-2"></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">2. Choose Batch</h2>
                    <span id="pos-batch-title" class="text-xs font-medium text-slate-500">Select a product</span>
                </div>
                <div class="space-y-4 p-4">
                    <p id="pos-batch-placeholder" class="rounded-lg border border-dashed border-slate-200 px-4 py-6 text-center text-sm text-slate-500">
                        Select a product above to see its batches with MFG date, EXP date and remaining balance.
                    </p>
                    <div id="pos-batch-list" class="hidden space-y-2"></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">3. Quantity</h2>
                    <span id="pos-selected-batch-hint" class="text-xs font-medium text-slate-500"></span>
                </div>
                <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
                    <label for="pos-qty" class="sr-only">Quantity</label>
                    <input id="pos-qty" type="number" step="1" min="1" inputmode="decimal" class="form-input sm:max-w-48" placeholder="Quantity" autocomplete="off" disabled>
                    <button id="pos-add-btn" type="button" class="btn btn-primary" disabled>Add to Sale</button>
                    <p class="text-xs text-slate-500 sm:ml-auto">Manual batch selection only. No auto-FIFO.</p>
                </div>
            </div>
        </section>

        <section class="xl:col-span-2">
            <div class="card xl:sticky xl:top-6">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Current Sale</h2>
                        <p id="pos-cart-count" class="mt-0.5 text-xs text-slate-500">0 lines</p>
                    </div>
                </div>
                <div class="space-y-4 p-4">
                    <div id="pos-error" class="hidden rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800" role="alert"></div>

                    <div class="overflow-x-auto">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Product / Batch</th>
                                    <th class="text-right">Unit Price</th>
                                    <th class="text-right">Qty</th>
                                    <th class="text-right">Amount</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="pos-cart"></tbody>
                        </table>
                    </div>

                    <p id="pos-cart-empty" class="rounded-lg border border-dashed border-slate-200 px-4 py-8 text-center text-sm text-slate-500">
                        No items yet. Pick a product and batch to start a sale.
                    </p>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="pos-customer-name" class="form-label">Customer Name <span class="font-normal text-slate-400">(optional)</span></label>
                            <input id="pos-customer-name" type="text" maxlength="255" class="form-input" placeholder="e.g. Customer A">
                        </div>
                        <div>
                            <label for="pos-customer-phone" class="form-label">Phone <span class="font-normal text-slate-400">(optional)</span></label>
                            <input id="pos-customer-phone" type="text" maxlength="50" class="form-input" placeholder="09-xxx-xxx-xxx">
                        </div>
                    </div>

                    <div>
                        <label for="pos-remarks" class="form-label">Remarks <span class="font-normal text-slate-400">(optional)</span></label>
                        <input id="pos-remarks" type="text" maxlength="500" class="form-input" placeholder="Any note for the invoice">
                    </div>

                    <div class="space-y-2 border-t border-slate-200 pt-4">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-slate-600">Total quantity</span>
                            <span id="pos-total-qty" class="text-lg font-semibold tabular-nums text-slate-900">0</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-slate-600">Total amount</span>
                            <span id="pos-total-amount" class="text-2xl font-semibold tabular-nums text-slate-900">0.00 {{ config('shop.currency') }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button id="pos-clear-btn" type="button" class="btn btn-secondary" disabled>Clear</button>
                        <button id="pos-confirm-btn" type="button" class="btn btn-primary flex-1" disabled>Confirm Sale &amp; Invoice</button>
                    </div>

                    <p class="text-xs text-slate-500">Confirming deducts stock immediately, logs OUT_POS transactions and opens the printable invoice.</p>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        window.posConfig = {{ $posData }};
    </script>
    @vite('resources/js/pos.js')
@endpush
