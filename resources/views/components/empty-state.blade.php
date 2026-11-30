@props([
    'title' => 'Nenhum registro encontrado',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'empty-state']) }}>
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
