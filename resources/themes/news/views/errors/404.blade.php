@extends('theme::layouts.app', ['meta' => ['title' => 'Page not found', 'robots' => 'noindex']])

@section('content')
    <div class="mx-auto max-w-2xl px-4 py-20 text-center">
        <p class="kicker">Error 404</p>
        <h1 class="headline mt-3 text-5xl">This page has gone to press elsewhere</h1>
        <p class="mt-4 font-serif text-lg italic text-[var(--ink-soft)]">The story you are looking for does not exist or has moved.</p>
        <div class="mt-8 border-y-4 border-double border-[var(--ink)] py-4">
            <a href="/" class="ui text-sm font-bold uppercase tracking-widest hover:text-[var(--color-primary)]">Back to the front page &rsaquo;</a>
        </div>
    </div>
@endsection
