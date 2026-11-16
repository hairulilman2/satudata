@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="admin-pagination">
        @if ($paginator->onFirstPage())
            <span class="admin-pagination-btn is-disabled" aria-hidden="true">&lsaquo;</span>
        @else
            <a class="admin-pagination-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya">&lsaquo;</a>
        @endif

        <span class="admin-pagination-info">{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }}</span>

        @if ($paginator->hasMorePages())
            <a class="admin-pagination-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya">&rsaquo;</a>
        @else
            <span class="admin-pagination-btn is-disabled" aria-hidden="true">&rsaquo;</span>
        @endif
    </nav>
@endif
