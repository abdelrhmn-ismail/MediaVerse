@extends('theme::layouts.app', ['meta' => ['title' => 'Page not found', 'robots' => 'noindex']])

@section('content')
    <div class="mx-auto max-w-2xl px-4 py-20 text-center">
        <p class="kicker">Error 404</p>
        <h1 class="headline mt-2 text-4xl sm:text-5xl">This page is off the board</h1>
        <p class="mt-4 font-serif text-lg text-gray-600">The page you are looking for does not exist or has moved. Try a search, or head back to the latest news.</p>
        <form action="/search" method="get" role="search" class="mx-auto mt-8 flex max-w-md">
            <label for="nf-search" class="sr-only">Search</label>
            <input id="nf-search" type="search" name="q" placeholder="Search news…" class="flex-1 border border-gray-400 px-3 py-2 focus:outline-none focus:border-[var(--color-primary)]">
            <button type="submit" class="bg-[var(--color-primary)] px-4 font-semibold text-white">Search</button>
        </form>
        <a href="/" class="mt-6 inline-block text-sm font-semibold text-[var(--color-primary)] hover:underline">← Back to the home page</a>
    </div>
@endsection
