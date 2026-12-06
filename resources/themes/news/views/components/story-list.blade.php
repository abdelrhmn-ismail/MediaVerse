{{-- Listing: first story large, the rest as rows with thumbnails, then pagination. --}}
@props(['articles', 'empty' => 'No stories here yet.'])

@if ($articles->isEmpty())
    <p class="py-16 text-center font-serif italic text-[var(--muted)]">{{ $empty }}</p>
@else
    @if ($articles->onFirstPage())
        <div class="py-8 border-b border-[var(--rule)]">
            <x-theme::article-card :article="$articles->first()" variant="lead" />
        </div>
        @foreach ($articles->skip(1) as $article)
            <x-theme::article-card :article="$article" variant="horizontal" />
        @endforeach
    @else
        @foreach ($articles as $article)
            <x-theme::article-card :article="$article" variant="horizontal" />
        @endforeach
    @endif
    <x-theme::pagination :paginator="$articles" />
@endif
