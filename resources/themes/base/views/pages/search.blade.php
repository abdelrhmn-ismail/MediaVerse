@extends('theme::layouts.app')

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-8">
        <h1 class="text-3xl font-bold">Search</h1>

        <form action="/search" method="get" role="search" class="mt-4 flex">
            <label for="search-q" class="sr-only">Search articles</label>
            <input id="search-q" type="search" name="q" value="{{ $query }}" placeholder="Search articles…" autofocus
                   class="flex-1 rounded-l border border-gray-300 px-4 py-2 focus:outline-none focus:border-[var(--color-primary)]">
            <button type="submit" class="rounded-r bg-[var(--color-primary)] px-5 text-white">Search</button>
        </form>

        @if ($articles === null)
            <p class="mt-8 text-gray-500">Type a word or phrase to search the articles.</p>
        @elseif ($articles->isEmpty())
            <p class="mt-8 text-gray-500">No articles found for “{{ $query }}”.</p>
        @else
            <p class="mt-8 text-sm text-gray-500">{{ $articles->total() }} {{ \Illuminate\Support\Str::plural('result', $articles->total()) }} for “{{ $query }}”</p>
            <x-theme::article-list :articles="$articles" heading="Search results" variant="horizontal" />
            <x-theme::pagination :paginator="$articles->withQueryString()" />
        @endif
    </div>
@endsection
