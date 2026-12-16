@extends('layouts.app', ['title' => 'Products'])

@use('App\Support\Money')
@use('App\Support\Quantity')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Products</h1>
            <p class="mt-1 text-sm text-slate-500">Product master: inventory code, product name and counting unit.</p>
        </div>
        <a href="{{ route('products.create') }}" class="btn btn-primary">Add Product</a>
    </div>

    <div class="card">
        <div class="card-header">
            <form method="GET" action="{{ route('products.index') }}" class="js-enter-submit flex w-full flex-wrap items-center gap-2 sm:w-auto">
                <label for="product-search" class="sr-only">Search products</label>
                <input id="product-search" type="search" name="search" value="{{ $search }}" placeholder="Search code or product name…" class="form-input w-full sm:w-72">
                <button type="submit" class="btn btn-secondary">Search</button>
                @if ($search !== '')
                    <a href="{{ route('products.index') }}" class="btn btn-secondary">Clear</a>
                @endif
            </form>
            <p class="text-xs text-slate-500">{{ Quantity::format($products->total()) }} product{{ $products->total() === 1 ? '' : 's' }}</p>
        </div>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Inventory Code</th>
                        <th>Product Name</th>
                        <th>Unit</th>
                        <th class="text-right">Unit Price</th>
                        <th class="text-right">Batches</th>
                        <th class="text-right">In Qty</th>
                        <th class="text-right">Out Qty</th>
                        <th class="text-right">Total Balance</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td class="font-mono text-xs font-semibold text-slate-900">{{ $product->inventory_code }}</td>
                            <td class="font-medium text-slate-900">{{ $product->name }}</td>
                            <td>{{ $product->unit }}</td>
                            <td class="text-right tabular-nums">{{ Money::format($product->unit_price) }}</td>
                            <td class="text-right tabular-nums">{{ Quantity::format($product->batches_count) }}</td>
                            <td class="text-right tabular-nums">{{ Quantity::format($product->inQty()) }}</td>
                            <td class="text-right tabular-nums">{{ Quantity::format($product->outQty()) }}</td>
                            <td class="text-right font-semibold tabular-nums text-slate-900">{{ Quantity::format($product->attributes['total_balance'] ?? 0) }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('batches.index', ['search' => $product->inventory_code]) }}" class="btn btn-secondary btn-sm">Batches</a>
                                    <a href="{{ route('batches.create', ['product_id' => $product->id]) }}" class="btn btn-secondary btn-sm">Stock In</a>
                                    <a href="{{ route('products.edit', $product) }}" class="btn btn-secondary btn-sm">Edit</a>
                                    @if ($product->batches_count === 0)
                                        <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Delete this product?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-10 text-center text-sm text-slate-500">
                                @if ($search !== '')
                                    No products match “{{ $search }}”.
                                    <a href="{{ route('products.index') }}" class="font-semibold text-emerald-700 hover:text-emerald-800">Clear search</a>
                                @else
                                    No products yet. <a href="{{ route('products.create') }}" class="font-semibold text-emerald-700 hover:text-emerald-800">Add your first product</a>.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">
                {{ $products->links() }}
            </div>
        @endif
    </div>
@endsection
