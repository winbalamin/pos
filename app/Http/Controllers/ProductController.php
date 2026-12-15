<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 100);

        $products = Product::query()
            ->search($search)
            ->withStockTotals()
            ->withCount('batches')
            ->orderBy('inventory_code')
            ->paginate(15)
            ->withQueryString();

        return view('products.index', compact('products', 'search'));
    }

    public function create(): View
    {
        return view('products.create');
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = Product::query()->create($request->validated());

        return redirect()
            ->route('products.index')
            ->with('success', "Product {$product->inventory_code} — {$product->name} was created.");
    }

    public function edit(Product $product): View
    {
        return view('products.edit', compact('product'));
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());

        return redirect()
            ->route('products.index')
            ->with('success', "Product {$product->inventory_code} — {$product->name} was updated.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->batches()->exists()) {
            return back()->with('error', "Cannot delete {$product->inventory_code} — {$product->name} because stock batches already exist for it.");
        }

        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('success', "Product {$product->inventory_code} — {$product->name} was deleted.");
    }
}
