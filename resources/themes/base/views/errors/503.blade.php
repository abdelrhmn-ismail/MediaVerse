@extends('theme::layouts.app', ['meta' => ['title' => 'Site under maintenance', 'robots' => 'noindex']])

@section('content')
    <div class="mx-auto max-w-xl px-4 py-24 text-center">
        <p class="text-6xl font-bold text-[var(--color-primary)]">503</p>
        <h1 class="mt-4 text-2xl font-bold">Site under maintenance</h1>
        <p class="mt-2 text-gray-600">We are making some improvements. Please check back soon.</p>
        <a href="/" class="mt-6 inline-block rounded bg-[var(--color-primary)] px-5 py-2 text-white">Back to the home page</a>
    </div>
@endsection
