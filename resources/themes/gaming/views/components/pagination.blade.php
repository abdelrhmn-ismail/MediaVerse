@props(['paginator'])

@if ($paginator && $paginator->hasPages())
    <nav aria-label="Pagination" class="mt-10 flex items-center justify-center gap-1.5 text-sm font-semibold">
        @if ($paginator->onFirstPage())
            <span class="rounded-lg px-3 py-2 text-zinc-600" aria-disabled="true">← Prev</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="rounded-lg bg-white/5 px-3 py-2 ring-1 ring-white/10 hover:bg-white/10">← Prev</a>
        @endif

        @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
            @if ($page === $paginator->currentPage())
                <span aria-current="page" class="rounded-lg bg-[var(--color-primary)] px-3.5 py-2 text-white">{{ $page }}</span>
            @else
                <a href="{{ $url }}" class="rounded-lg bg-white/5 px-3.5 py-2 ring-1 ring-white/10 hover:bg-white/10">{{ $page }}</a>
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="rounded-lg bg-white/5 px-3 py-2 ring-1 ring-white/10 hover:bg-white/10">Next →</a>
        @else
            <span class="rounded-lg px-3 py-2 text-zinc-600" aria-disabled="true">Next →</span>
        @endif
    </nav>
@endif
