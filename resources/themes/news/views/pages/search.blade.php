@extends('theme::layouts.app')

@section('content')
    <div class="mx-auto max-w-4xl px-4 py-8">
        <x-theme::listing-header label="Archive" title="Search the paper">
            <form action="/search" method="get" role="search" class="mx-auto mt-6 flex max-w-xl border-2 border-[var(--ink)]">
                <label for="search-q" class="sr-only">Search articles</label>
                <input id="search-q" type="search" name="q" value="{{ $query }}" placeholder="Search stories…" autofocus
                       class="flex-1 bg-transparent px-4 py-2 font-serif focus:outline-none">
                <button type="submit" class="ui bg-[var(--ink)] px-5 text-xs font-bold uppercase tracking-widest text-[var(--paper)]">Search</button>
            </form>
        </x-theme::listing-header>

        @if ($articles === null)
            <p class="py-16 text-center font-serif italic text-[var(--muted)]">Type a word or phrase to search the archive.</p>
        @elseif ($articles->isEmpty())
            <p class="py-16 text-center font-serif italic text-[var(--muted)]">No stories found for “{{ $query }}”.</p>
        @else
            <p class="ui pt-6 text-xs uppercase tracking-widest text-[var(--muted)]">{{ $articles->total() }} {{ \Illuminate\Support\Str::plural('result', $articles->total()) }} for “{{ $query }}”</p>
            <h2 class="sr-only">Search results</h2>
            @foreach ($articles as $article)
                <x-theme::article-card :article="$article" variant="horizontal" />
            @endforeach
            <x-theme::pagination :paginator="$articles->withQueryString()" />
        @endif
    </div>
@endsection
