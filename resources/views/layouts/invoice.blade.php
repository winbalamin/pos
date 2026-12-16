<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Invoice' }} · {{ config('shop.name') }}</title>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-slate-100 font-sans text-slate-900 antialiased print:bg-white">
    <div class="print:hidden">
        <div class="mx-auto flex max-w-[210mm] flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-0">
            <a href="{{ route('invoices.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">← Back to invoices</a>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('pos.index') }}" class="btn btn-secondary">New Sale</a>
                <a href="{{ route('invoices.edit', $sale) }}" class="btn btn-secondary">Edit Invoice</a>
                <button type="button" onclick="window.print()" class="btn btn-primary">Print / Save as PDF</button>
            </div>
        </div>

        @if (session('success'))
            <div class="mx-auto mb-3 max-w-[210mm] rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 print:hidden" role="status">
                {{ session('success') }}
            </div>
        @endif
    </div>

    <main class="mx-auto mb-10 w-full max-w-[210mm] bg-white p-6 shadow-sm sm:p-10 print:mb-0 print:max-w-none print:p-0 print:shadow-none">
        @yield('content')
    </main>
</body>
</html>
