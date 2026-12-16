@extends('layouts.app', ['title' => 'Add Product'])

@section('content')
    <div>
        <a href="{{ route('products.index') }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">← Back to products</a>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">Add Product</h1>
        <p class="mt-1 text-sm text-slate-500">Create a product in the master list before recording stock in.</p>
    </div>

    <div class="card max-w-2xl p-5 sm:p-6">
        <form method="POST" action="{{ route('products.store') }}" novalidate>
            @csrf
            @include('products._form', ['product' => null, 'submitLabel' => 'Save Product'])
        </form>
    </div>
@endsection
