@props([
    'paginator',
    'label' => 'Paginação',
])

@if ($paginator->hasPages())
    <nav class="pagination" aria-label="{{ $label }}">
        <div class="pagination-info">
            @if (method_exists($paginator, 'total'))
                Mostrando {{ $paginator->firstItem() ?? 0 }} a {{ $paginator->lastItem() ?? 0 }} de {{ $paginator->total() }} registros
            @else
                Página {{ $paginator->currentPage() }}
            @endif
        </div>

        <div class="pagination-links">
            @if ($paginator->onFirstPage())
                <span class="pagination-link is-disabled" aria-disabled="true">Anterior</span>
            @else
                <a class="pagination-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Anterior</a>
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
                <a class="pagination-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Próxima</a>
            @else
                <span class="pagination-link is-disabled" aria-disabled="true">Próxima</span>
            @endif
        </div>
    </nav>
@endif
