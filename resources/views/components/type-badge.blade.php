@props(['type'])

@php
    $classes = match ($type) {
        \App\Enums\TransactionType::In => 'badge badge-ok',
        \App\Enums\TransactionType::OutPos => 'badge badge-info',
        default => 'badge badge-violet',
    };
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>{{ $type->label() }}</span>
