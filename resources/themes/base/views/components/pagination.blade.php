@props(['paginator'])

@if ($paginator && $paginator->hasPages())
    <nav aria-label="Pagination" class="mt-8 flex items-center justify-center gap-1 text-sm">
        @if ($paginator->onFirstPage())
            <span class="px-3 py-1.5 text-gray-400" aria-disabled="true">Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="px-3 py-1.5 rounded hover:bg-gray-100">Previous</a>
        @endif

        @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
            @if ($page === $paginator->currentPage())
                <span aria-current="page" class="px-3 py-1.5 rounded bg-[var(--color-primary)] text-white">{{ $page }}</span>
            @else
                <a href="{{ $url }}" class="px-3 py-1.5 rounded hover:bg-gray-100">{{ $page }}</a>
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="px-3 py-1.5 rounded hover:bg-gray-100">Next</a>
        @else
            <span class="px-3 py-1.5 text-gray-400" aria-disabled="true">Next</span>
        @endif
    </nav>
@endif
