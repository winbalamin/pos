<div class="space-y-5">
    <div>
        <label for="inventory_code" class="form-label">Inventory Code</label>
        <input id="inventory_code" name="inventory_code" type="text" value="{{ old('inventory_code', $product?->inventory_code) }}" required maxlength="50" class="form-input font-mono uppercase" placeholder="e.g. BEV-001" autocomplete="off">
        <p class="form-hint">Unique code for this product. Saved in uppercase.</p>
        @error('inventory_code')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="name" class="form-label">Product Name</label>
        <input id="name" name="name" type="text" value="{{ old('name', $product?->name) }}" required maxlength="255" class="form-input" placeholder="e.g. Herbal Energy Drink 250ml">
        @error('name')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="unit" class="form-label">Unit</label>
        <input id="unit" name="unit" type="text" value="{{ old('unit', $product?->unit) }}" required maxlength="30" class="form-input" placeholder="e.g. Can, Bottle, Box" list="unit-suggestions" autocomplete="off">
        <datalist id="unit-suggestions">
            <option value="Can"></option>
            <option value="Bottle"></option>
            <option value="Box"></option>
            <option value="Pack"></option>
            <option value="Piece"></option>
        </datalist>
        <p class="form-hint">Counting unit shown on stock, POS and reports.</p>
        @error('unit')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="unit_price" class="form-label">Unit Price ({{ config('shop.currency') }})</label>
        <input id="unit_price" name="unit_price" type="number" value="{{ old('unit_price', $product?->unit_price ?? '0') }}" min="0" step="0.01" inputmode="decimal" class="form-input" placeholder="e.g. 1500">
        <p class="form-hint">Selling price used on POS invoices. Can be 0 if you only track stock.</p>
        @error('unit_price')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="mt-6 flex items-center gap-2">
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
    <a href="{{ route('products.index') }}" class="btn btn-secondary">Cancel</a>
</div>
