@php
    $expiryOptions = [
        '' => 'Any expiry status',
        'expired' => 'Expired only',
        'expiring' => 'Expiring within 30 days',
        'ok' => 'OK (beyond 30 days)',
        'out' => 'Zero balance',
    ];
@endphp

<form method="GET" action="{{ $action }}" class="js-enter-submit card p-4">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label for="filter-search" class="form-label">Search</label>
            <input id="filter-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Code, product or batch no…" class="form-input">
        </div>

        @isset($products)
            <div>
                <label for="filter-product" class="form-label">Product</label>
                <select id="filter-product" name="product_id" class="form-input">
                    <option value="">All products</option>
                    @foreach ($products as $productOption)
                        <option value="{{ $productOption->id }}" @selected((string) ($filters['product_id'] ?? '') === (string) $productOption->id)>
                            {{ $productOption->inventory_code }} — {{ $productOption->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endisset

        <div>
            <label for="filter-mfg-from" class="form-label">MFG Date from</label>
            <input id="filter-mfg-from" type="date" name="mfg_from" value="{{ $filters['mfg_from'] ?? '' }}" class="form-input">
        </div>

        <div>
            <label for="filter-mfg-to" class="form-label">MFG Date to</label>
            <input id="filter-mfg-to" type="date" name="mfg_to" value="{{ $filters['mfg_to'] ?? '' }}" class="form-input">
        </div>

        <div>
            <label for="filter-exp-from" class="form-label">Expire Date from</label>
            <input id="filter-exp-from" type="date" name="exp_from" value="{{ $filters['exp_from'] ?? '' }}" class="form-input">
        </div>

        <div>
            <label for="filter-exp-to" class="form-label">Expire Date to</label>
            <input id="filter-exp-to" type="date" name="exp_to" value="{{ $filters['exp_to'] ?? '' }}" class="form-input">
        </div>

        <div>
            <label for="filter-expiry" class="form-label">Expiry status</label>
            <select id="filter-expiry" name="expiry" class="form-input">
                @foreach ($expiryOptions as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['expiry'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="btn btn-primary">Apply Filters</button>
            <a href="{{ $action }}" class="btn btn-secondary">Reset</a>
        </div>
    </div>
</form>
