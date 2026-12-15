@extends('layouts.guest', ['title' => 'Sign in'])

@section('content')
    <div class="mb-6 flex flex-col items-center text-center">
        <span class="mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-600 text-lg font-bold text-white shadow-sm">B</span>
        <h1 class="text-xl font-semibold tracking-tight text-slate-900">Sign in to BatchPOS</h1>
        <p class="mt-1 text-sm text-slate-500">Batch-based inventory &amp; sales for your shop</p>
    </div>

    <div class="card p-6 sm:p-8">
        @if ($errors->any())
            <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <ul class="list-inside list-disc space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="email" class="form-label">Email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="form-input" placeholder="owner@batchpos.test">
            </div>

            <div>
                <label for="password" class="form-label">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" class="form-input" placeholder="••••••••">
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" @checked(old('remember'))>
                Remember me on this device
            </label>

            <button type="submit" class="btn btn-primary w-full">Sign in</button>
        </form>

        @if (app()->isLocal())
            <div class="mt-6 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600">
                <p class="font-semibold text-slate-700">Seeded owner account</p>
                <p class="mt-1">Email: <span class="font-mono">owner@batchpos.test</span> · Password: <span class="font-mono">password</span></p>
            </div>
        @endif
    </div>
@endsection
