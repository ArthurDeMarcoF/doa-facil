@props([
    'title' => null,
    'subtitle' => null,
    'label' => null,
    'value' => null,
    'description' => null,
    'actions' => null,
    'footer' => null,
])

@if ($value !== null)
    <article {{ $attributes->merge(['class' => 'stat-card']) }}>
        @if ($label ?? $title)
            <p class="stat-label">{{ $label ?? $title }}</p>
        @endif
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
                <div>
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
