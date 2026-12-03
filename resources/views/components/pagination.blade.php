@props([
    'paginator',
    'label' => 'Paginação',
])

@if ($paginator->hasPages())
    <nav class="pagination" aria-label="{{ $label }}">
        <div class="pagination-info">
            @if (method_exists($paginator, 'total'))
                Mostrando <strong>{{ $paginator->firstItem() ?? 0 }}</strong> a <strong>{{ $paginator->lastItem() ?? 0 }}</strong> de <strong>{{ $paginator->total() }}</strong> registros
            @else
                Página <strong>{{ $paginator->currentPage() }}</strong>
            @endif
        </div>

        <div class="pagination-links">
            @if ($paginator->onFirstPage())
                <span class="pagination-link is-disabled" aria-disabled="true">
                    <x-icon name="arrow-left" />
                    <span>Anterior</span>
                </span>
            @else
                <a class="pagination-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">
                    <x-icon name="arrow-left" />
                    <span>Anterior</span>
                </a>
            @endif

            @if (method_exists($paginator, 'lastPage'))
                @php
                    $start = max(1, $paginator->currentPage() - 2);
                    $end = min($paginator->lastPage(), $paginator->currentPage() + 2);
                @endphp

                @for ($page = $start; $page <= $end; $page++)
                    @if ($page === $paginator->currentPage())
                        <span class="pagination-link is-active" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="pagination-link" href="{{ $paginator->url($page) }}">{{ $page }}</a>
                    @endif
                @endfor
            @endif

            @if ($paginator->hasMorePages())
                <a class="pagination-link" href="{{ $paginator->nextPageUrl() }}" rel="next">
                    <span>Próxima</span>
                    <x-icon name="arrow-right" />
                </a>
            @else
                <span class="pagination-link is-disabled" aria-disabled="true">
                    <span>Próxima</span>
                    <x-icon name="arrow-right" />
                </span>
            @endif
        </div>
    </nav>
@endif
