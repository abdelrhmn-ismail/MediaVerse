@extends('theme::layouts.app')

@section('content')
    <div class="mx-auto max-w-4xl px-4 py-6">
        <x-theme::page-header title="Search" />

        <form action="/search" method="get" role="search" class="mt-6 flex">
            <label for="search-q" class="sr-only">Search articles</label>
            <input id="search-q" type="search" name="q" value="{{ $query }}" placeholder="Search news, companies, topics…" autofocus
                   class="flex-1 border border-gray-400 px-4 py-2.5 focus:outline-none focus:border-[var(--color-primary)]">
            <button type="submit" class="bg-[var(--color-primary)] px-6 font-semibold text-white">Search</button>
        </form>

        @if ($articles === null)
            <p class="mt-8 text-gray-500">Type a word or phrase to search the news.</p>
        @elseif ($articles->isEmpty())
            <p class="mt-8 text-gray-500">No articles found for “{{ $query }}”.</p>
        @else
            <p class="mt-8 text-sm text-gray-500">{{ $articles->total() }} {{ \Illuminate\Support\Str::plural('result', $articles->total()) }} for “<span class="font-semibold text-gray-800">{{ $query }}</span>”</p>
            <x-theme::article-list :articles="$articles" heading="Search results" variant="timeline" />
            <x-theme::pagination :paginator="$articles->withQueryString()" />
        @endif
    </div>
@endsection
