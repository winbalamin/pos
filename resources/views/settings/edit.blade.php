@extends('layouts.app', ['title' => 'Shop Settings'])

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Shop Settings</h1>
            <p class="mt-1 text-sm text-slate-500">Shop name, address and phone number shown on printed invoices and POS pages.</p>
        </div>
        <a href="{{ route('invoices.index') }}" class="btn btn-secondary">View Invoices</a>
    </div>

    <div class="card max-w-2xl p-5 sm:p-6">
        <form method="POST" action="{{ route('settings.update') }}" class="space-y-5" novalidate>
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="form-label">Shop Name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $settings->name) }}" required maxlength="255" class="form-input" placeholder="e.g. Shwe Sin Cosmetics & Pharmacy" autocomplete="organization">
                @error('name')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="address" class="form-label">Address</label>
                <textarea id="address" name="address" rows="3" maxlength="1000" class="form-input" placeholder="No., Street, Township, City">{{ old('address', $settings->address) }}</textarea>
                @error('address')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="phone" class="form-label">Phone Number</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone', $settings->phone) }}" maxlength="50" class="form-input" placeholder="e.g. 09-123-456-789" autocomplete="tel">
                    @error('phone')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="form-label">Email <span class="font-normal text-slate-400">(optional)</span></label>
                    <input id="email" name="email" type="email" value="{{ old('email', $settings->email) }}" maxlength="255" class="form-input" placeholder="shop@example.com" autocomplete="email">
                    @error('email')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="currency" class="form-label">Currency</label>
                    <input id="currency" name="currency" type="text" value="{{ old('currency', $settings->currency) }}" required maxlength="10" class="form-input uppercase" placeholder="MMK" autocomplete="off">
                    <p class="form-hint">Shown on invoices and POS totals, e.g. MMK.</p>
                    @error('currency')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="invoice_footer" class="form-label">Invoice Footer <span class="font-normal text-slate-400">(optional)</span></label>
                    <input id="invoice_footer" name="invoice_footer" type="text" value="{{ old('invoice_footer', $settings->invoice_footer) }}" maxlength="500" class="form-input" placeholder="Thank you for your purchase." autocomplete="off">
                    @error('invoice_footer')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600">
                These details are used on every new invoice header and printed invoice. Existing invoices will also show the updated shop details.
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="btn btn-primary">Save Settings</button>
                <a href="{{ route('dashboard') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
@endsection
