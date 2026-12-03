@props([
    'variant' => 'neutral',
    'dot' => false,
])

@php
    $variantClass = match ($variant) {
        'success' => 'badge-success',
        'warning' => 'badge-warning',
        'danger' => 'badge-danger',
        default => 'badge-neutral',
    };
@endphp

<span {{ $attributes->merge(['class' => 'badge '.$variantClass.($dot ? ' badge-dot' : '')]) }}>
    {{ $slot }}
</span>
