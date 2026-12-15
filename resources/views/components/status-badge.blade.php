@props(['status' => 'ok', 'label' => null])

@php
    $classes = match ($status) {
        'expired' => 'badge badge-danger',
        'expiring' => 'badge badge-warning',
        default => 'badge badge-ok',
    };

    $text = $label ?? match ($status) {
        'expired' => 'Expired',
        'expiring' => 'Expiring soon',
        default => 'OK',
    };
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>{{ $text }}</span>
