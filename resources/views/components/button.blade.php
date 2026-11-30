@props([
    'href' => null,
    'type' => 'button',
    'variant' => 'primary',
    'size' => null,
])

@php
    $classes = collect([
        'btn',
        match ($variant) {
            'secondary' => 'btn-secondary',
            'outline' => 'btn-outline',
            'danger' => 'btn-danger',
            default => 'btn-primary',
        },
        $size === 'sm' ? 'btn-sm' : null,
    ])->filter()->implode(' ');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
