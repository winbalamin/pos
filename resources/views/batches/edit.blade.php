@extends('layouts.app', ['title' => 'Edit Batch '.$batch->displayName()])

@use('App\Support\Quantity')

@section('content')
    <div>
        <a href="{{ route('batches.show', $batch) }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">← Back to batch</a>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">Edit Batch</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $batch->product->inventory_code }} · {{ $batch->product->name }} · Batch {{ $batch->displayName() }}</p>
    </div>

    <div class="card max-w-2xl p-5 sm:p-6">
        <form method="POST" action="{{ route('batches.update', $batch) }}" class="space-y-5" novalidate>
            @csrf
            @method('PUT')

            <div>
                <p class="form-label">Product</p>
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                    <span class="font-mono text-xs font-semibold text-slate-900">{{ $batch->product->inventory_code }}</span>
                    · {{ $batch->product->name }} ({{ $batch->product->unit }})
                </div>
            </div>

            <div>
                <label for="batch_no" class="form-label">Batch No <span class="font-normal text-slate-400">(optional)</span></label>
                <input id="batch_no" name="batch_no" type="text" value="{{ old('batch_no', $batch->batch_no) }}" maxlength="100" class="form-input" placeholder="e.g. OCT-2026" autocomplete="off">
                <p class="form-hint">Must be unique for this product when provided. Leave empty to show the batch by its ID.</p>
                @error('batch_no')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="mfg_date" class="form-label">Manufacturing Date</label>
                    <input id="mfg_date" name="mfg_date" type="date" value="{{ old('mfg_date', $batch->mfg_date->toDateString()) }}" required class="form-input">
                    @error('mfg_date')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="exp_date" class="form-label">Expire Date</label>
                    <input id="exp_date" name="exp_date" type="date" value="{{ old('exp_date', $batch->exp_date->toDateString()) }}" required class="form-input">
                    @error('exp_date')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600">
                Current balance: <span class="font-semibold text-slate-800">{{ Quantity::format($batch->current_balance) }} {{ $batch->product->unit }}</span>
                (initial {{ Quantity::format($batch->initial_qty) }}).
                Stock quantities are not edited here — use <a href="{{ route('batches.show', $batch) }}" class="font-semibold text-emerald-700 hover:text-emerald-800">Adjust Stock</a> or record a new Stock In.
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="btn btn-primary">Update Batch</button>
                <a href="{{ route('batches.show', $batch) }}" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
@endsection
