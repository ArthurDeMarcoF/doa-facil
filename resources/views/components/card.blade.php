@props([
    'title' => null,
    'subtitle' => null,
    'label' => null,
    'value' => null,
    'description' => null,
    'icon' => null,
    'tone' => 'primary',
    'actions' => null,
    'footer' => null,
])

@if ($value !== null)
    @php
        $toneClass = match ($tone) {
            'success' => 'stat-card-success',
            'warning' => 'stat-card-warning',
            'danger' => 'stat-card-danger',
            'neutral' => 'stat-card-neutral',
            default => 'stat-card-primary',
        };
    @endphp
    <article {{ $attributes->merge(['class' => 'stat-card '.$toneClass]) }}>
        <div class="stat-card-top">
            @if ($label ?? $title)
                <p class="stat-label">{{ $label ?? $title }}</p>
            @endif
            @if ($icon)
                <span class="stat-icon" aria-hidden="true">
                    <x-icon :name="$icon" />
                </span>
            @endif
        </div>
        <p class="stat-value">{{ $value }}</p>
        @if ($description ?? $subtitle)
            <p class="stat-description">{{ $description ?? $subtitle }}</p>
        @endif
        {{ $slot }}
    </article>
@else
    <section {{ $attributes->merge(['class' => 'card']) }}>
        @if ($title || $actions)
            <header class="card-header">
                <div class="card-header-text">
                    @if ($title)
                        <h2 class="card-title">{{ $title }}</h2>
                    @endif
                    @if ($subtitle)
                        <p class="card-subtitle">{{ $subtitle }}</p>
                    @endif
                </div>
                @if ($actions)
                    <div class="page-actions">
                        {{ $actions }}
                    </div>
                @endif
            </header>
        @endif

        <div class="card-body">
            {{ $slot }}
        </div>

        @if ($footer)
            <footer class="card-footer">
                {{ $footer }}
            </footer>
        @endif
    </section>
@endif
