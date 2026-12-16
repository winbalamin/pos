@extends('layouts.app', ['title' => 'Stock In'])

@section('content')
    <div>
        <a href="{{ route('batches.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">← Back to batches</a>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">Stock In — New Batch</h1>
        <p class="mt-1 text-sm text-slate-500">Each stock receipt is stored as a separate batch with its own MFG and EXP dates.</p>
    </div>

    @if ($products->isEmpty())
        <div class="card p-8 text-center">
            <h2 class="text-lg font-semibold text-slate-900">No products yet</h2>
            <p class="mt-1 text-sm text-slate-500">Add a product to the master list first, then record its stock in.</p>
            <a href="{{ route('products.create') }}" class="btn btn-primary mt-4">Add Product</a>
        </div>
    @else
        <div class="card max-w-2xl p-5 sm:p-6">
            <form method="POST" action="{{ route('batches.store') }}" class="space-y-5" novalidate>
                @csrf

                <div>
                    <label for="product_id" class="form-label">Product</label>
                    <select id="product_id" name="product_id" required class="form-input">
                        <option value="">Select product…</option>
                        @foreach ($products as $productOption)
                            <option value="{{ $productOption->id }}" @selected((string) old('product_id', $selectedProductId) === (string) $productOption->id)>
                                {{ $productOption->inventory_code }} — {{ $productOption->name }} ({{ $productOption->unit }})
                            </option>
                        @endforeach
                    </select>
                    @error('product_id')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="batch_no" class="form-label">Batch No <span class="font-normal text-slate-400">(optional)</span></label>
                        <input id="batch_no" name="batch_no" type="text" value="{{ old('batch_no') }}" maxlength="100" class="form-input" placeholder="e.g. OCT-2026" autocomplete="off">
                        <p class="form-hint">Must be unique for the same product when provided.</p>
                        @error('batch_no')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="initial_qty" class="form-label">In Quantity</label>
                        <input id="initial_qty" name="initial_qty" type="number" value="{{ old('initial_qty') }}" required min="1" step="1" inputmode="decimal" class="form-input" placeholder="e.g. 10" autocomplete="off">
                        @error('initial_qty')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="mfg_date" class="form-label">Manufacturing Date</label>
                        <input id="mfg_date" name="mfg_date" type="date" value="{{ old('mfg_date') }}" required class="form-input">
                        @error('mfg_date')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="exp_date" class="form-label">Expire Date</label>
                        <input id="exp_date" name="exp_date" type="date" value="{{ old('exp_date') }}" required class="form-input">
                        @error('exp_date')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="remarks" class="form-label">Remarks <span class="font-normal text-slate-400">(optional)</span></label>
                    <textarea id="remarks" name="remarks" rows="2" maxlength="1000" class="form-input" placeholder="Supplier, invoice no. or any note…">{{ old('remarks') }}</textarea>
                    @error('remarks')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600">
                    The in quantity is added to the new batch and recorded as an <span class="font-semibold text-slate-700">IN</span> transaction on the stock movement log.
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="btn btn-primary">Record Stock In</button>
                    <a href="{{ route('batches.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    @endif
@endsection
