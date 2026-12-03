@props([
    'title' => 'Nenhum registro encontrado',
    'description' => null,
    'icon' => 'inbox',
])

<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    <span class="empty-state-icon" aria-hidden="true">
        <x-icon :name="$icon" />
    </span>
    <h3 class="empty-state-title">{{ $title }}</h3>
    @if ($description)
        <p class="empty-state-description">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="empty-state-actions">
            {{ $slot }}
        </div>
    @endif
</div>
