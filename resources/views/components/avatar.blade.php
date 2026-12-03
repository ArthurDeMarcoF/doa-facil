@props([
    'user' => null,
    'size' => 'md',
    'alt' => null,
])

@php
    $sizeClass = match ($size) {
        'sm', 'md', 'lg', 'xl' => 'avatar-'.$size,
        default => 'avatar-md',
    };

    $avatarUrl = $user?->avatar_url;
    $initials = trim((string) ($user?->initials ?? ''));
    $initials = $initials !== '' ? $initials : '?';
    $altText = $alt ?? ($user?->name ? 'Foto de perfil de '.$user->name : 'Foto de perfil');
@endphp

<span {{ $attributes->class(['avatar', $sizeClass, 'has-image' => (bool) $avatarUrl]) }}>
    @if ($avatarUrl)
        <img
            class="avatar-img"
            src="{{ $avatarUrl }}"
            alt="{{ $altText }}"
            loading="lazy"
            decoding="async"
        >
    @else
        <span class="avatar-initials" aria-hidden="true">{{ $initials }}</span>
    @endif
</span>
