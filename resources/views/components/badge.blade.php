@props([
    'variant' => 'neutral',
])

@php
    $variantClass = match ($variant) {
        'success' => 'badge-success',
        'warning' => 'badge-warning',
        'danger' => 'badge-danger',
        default => 'badge-neutral',
    };
@endphp

<span {{ $attributes->merge(['class' => 'badge '.$variantClass]) }}>
    {{ $slot }}
</span>
