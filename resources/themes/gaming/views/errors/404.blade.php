@extends('theme::layouts.app', ['meta' => ['title' => 'Page not found', 'robots' => 'noindex']])

@section('content')
    <div class="mx-auto max-w-xl px-4 py-28 text-center">
        <p class="font-display text-8xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-[var(--color-primary)] to-[var(--color-accent)]">404</p>
        <h1 class="mt-4 font-display text-3xl font-bold uppercase">Page not found</h1>
        <p class="mt-2 text-zinc-400">Game over — this page does not exist or has moved.</p>
        <a href="/" class="mt-8 inline-block rounded-xl bg-[var(--color-primary)] px-6 py-3 font-bold uppercase tracking-wide hover:brightness-110">Back to home</a>
    </div>
@endsection
