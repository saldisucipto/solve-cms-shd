@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Navigasi halaman">
        @if ($paginator->onFirstPage())
            <span class="pagination__link is-disabled" aria-disabled="true">&larr; Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="pagination__link" rel="prev">&larr; Sebelumnya</a>
        @endif

        <ul class="pagination__pages">
            @foreach ($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
                <li>
                    @if ($page === $paginator->currentPage())
                        <span class="pagination__page is-active" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="pagination__page">{{ $page }}</a>
                    @endif
                </li>
            @endforeach
        </ul>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="pagination__link" rel="next">Berikutnya &rarr;</a>
        @else
            <span class="pagination__link is-disabled" aria-disabled="true">Berikutnya &rarr;</span>
        @endif
    </nav>
@endif
