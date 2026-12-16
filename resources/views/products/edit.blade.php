@extends('layouts.app', ['title' => 'Edit Product'])

@section('content')
    <div>
        <a href="{{ route('products.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">← Back to products</a>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">Edit Product</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $product->inventory_code }} · {{ $product->name }}</p>
    </div>

    <div class="card max-w-2xl p-5 sm:p-6">
        <form method="POST" action="{{ route('products.update', $product) }}" novalidate>
            @csrf
            @method('PUT')
            @include('products._form', ['product' => $product, 'submitLabel' => 'Update Product'])
        </form>
    </div>
@endsection
