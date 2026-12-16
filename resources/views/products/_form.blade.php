@php
    $unitOptions = [
        'Can',
        'Bottle',
        'Box',
        'Pack',
        'Piece',
        'Tube',
        'Jar',
        'Bar',
        'Strip',
        'Sachet',
        'Roll',
        'Bag',
        'Set',
        'Pair',
    ];

    $currentUnit = old('unit', $product?->unit);

    if (filled($currentUnit) && ! in_array($currentUnit, $unitOptions, true)) {
        $unitOptions[] = $currentUnit;
    }

    $priceValue = old('unit_price', $product ? (float) $product->unit_price : '');
@endphp

<div class="space-y-5">
    <div>
        <label for="inventory_code" class="form-label">Inventory Code</label>
        <input id="inventory_code" name="inventory_code" type="text" value="{{ old('inventory_code', $product?->inventory_code) }}" required maxlength="50" class="form-input font-mono uppercase" placeholder="e.g. COS-001" autocomplete="off">
        <p class="form-hint">Unique code for this product. Saved in uppercase.</p>
        @error('inventory_code')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="name" class="form-label">Product Name</label>
        <input id="name" name="name" type="text" value="{{ old('name', $product?->name) }}" required maxlength="255" class="form-input" placeholder="e.g. Pond's White Beauty Facial Foam 100g">
        @error('name')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="unit" class="form-label">Unit</label>
        <select id="unit" name="unit" required class="form-input">
            <option value="" disabled @selected(blank($currentUnit))>Select unit…</option>
            @foreach ($unitOptions as $unitOption)
                <option value="{{ $unitOption }}" @selected($currentUnit === $unitOption)>{{ $unitOption }}</option>
            @endforeach
        </select>
        <p class="form-hint">Counting unit shown on stock, POS and reports.</p>
        @error('unit')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="unit_price" class="form-label">Unit Price ({{ config('shop.currency') }})</label>
        <input id="unit_price" name="unit_price" type="number" value="{{ $priceValue }}" min="0" step="1" inputmode="numeric" class="form-input" placeholder="e.g. 1500" autocomplete="off">
        <p class="form-hint">Selling price used on POS invoices. Whole numbers only — use the arrows to change by 1, or leave empty for 0.</p>
        @error('unit_price')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="mt-6 flex items-center gap-2">
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
    <a href="{{ route('products.index') }}" class="btn btn-secondary">Cancel</a>
</div>
