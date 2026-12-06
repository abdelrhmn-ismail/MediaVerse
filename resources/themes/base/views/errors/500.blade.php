@extends('theme::layouts.app', ['meta' => ['title' => 'Something went wrong', 'robots' => 'noindex']])

@section('content')
    <div class="mx-auto max-w-xl px-4 py-24 text-center">
        <p class="text-6xl font-bold text-[var(--color-primary)]">500</p>
        <h1 class="mt-4 text-2xl font-bold">Something went wrong</h1>
        <p class="mt-2 text-gray-600">An error occurred on our side. Please try again in a few minutes.</p>
        <a href="/" class="mt-6 inline-block rounded bg-[var(--color-primary)] px-5 py-2 text-white">Back to the home page</a>
    </div>
@endsection
