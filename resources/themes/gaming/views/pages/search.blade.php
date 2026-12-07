@extends('theme::layouts.app')

@section('content')
    <div class="mx-auto max-w-5xl px-4 py-10">
        <h1 class="font-display text-5xl font-bold uppercase">Search</h1>

        <form action="/search" method="get" role="search" class="mt-5 flex gap-2">
            <label for="search-q" class="sr-only">Search articles</label>
            <input id="search-q" type="search" name="q" value="{{ $query }}" placeholder="Games, news, guides…" autofocus
                   class="flex-1 rounded-xl border border-white/10 bg-white/5 px-5 py-3 text-lg placeholder-zinc-500 focus:outline-none focus:border-[var(--color-primary)] focus:ring-2 focus:ring-[var(--color-primary)]/40">
            <button type="submit" class="rounded-xl bg-[var(--color-primary)] px-6 font-bold uppercase tracking-wide hover:brightness-110">Go</button>
        </form>

        @if ($articles === null)
            <p class="mt-10 text-zinc-500">Type at least two characters to search.</p>
        @elseif ($articles->isEmpty())
            <p class="mt-10 text-zinc-400">No results for “{{ $query }}”. Try another word.</p>
        @else
            <p class="mt-8 mb-4 text-sm text-zinc-400">{{ $articles->total() }} {{ \Illuminate\Support\Str::plural('result', $articles->total()) }} for “<span class="text-white">{{ $query }}</span>”</p>
            <h2 class="sr-only">Search results</h2>
            <div class="space-y-4">
                @foreach ($articles as $article)
                    <x-theme::list-item :article="$article" />
                @endforeach
            </div>
            <x-theme::pagination :paginator="$articles->withQueryString()" />
        @endif
    </div>
@endsection
