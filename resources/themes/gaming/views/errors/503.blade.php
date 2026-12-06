@extends('theme::layouts.app', ['meta' => ['title' => 'Under maintenance', 'robots' => 'noindex']])

@section('content')
    <div class="mx-auto max-w-xl px-4 py-28 text-center">
        <p class="font-display text-8xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-[var(--color-primary)] to-[var(--color-accent)]">503</p>
        <h1 class="mt-4 font-display text-3xl font-bold uppercase">Under maintenance</h1>
        <p class="mt-2 text-zinc-400">We are patching the site. Back online soon.</p>
    </div>
@endsection
