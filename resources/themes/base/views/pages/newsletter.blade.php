@extends('theme::layouts.app')

{{-- $state: form | subscribed | unsubscribed | confirm (unsubscribe link opened) | invalid --}}
@section('content')
    <div class="mx-auto max-w-2xl px-4 py-12">
        @if ($state === 'subscribed')
            <h1 class="text-3xl font-bold">You're signed up</h1>
            <p class="mt-3 opacity-80">Thanks for subscribing to {{ $site->name ?? config('app.name') }}. The top stories will arrive in your inbox.</p>
            <p class="mt-6"><a href="/" class="font-semibold text-[var(--color-primary)] hover:underline">Back to the home page</a></p>
        @elseif ($state === 'unsubscribed')
            <h1 class="text-3xl font-bold">You're unsubscribed</h1>
            <p class="mt-3 opacity-80">You won't receive the newsletter any more. Changed your mind? Sign up again below.</p>
            <x-theme::newsletter-box id="newsletter-page-email" title="Sign up again" text="" class="mt-8" />
        @elseif ($state === 'confirm')
            <h1 class="text-3xl font-bold">Unsubscribe</h1>
            <p class="mt-3 opacity-80">Stop receiving the {{ $site->name ?? config('app.name') }} newsletter?</p>
            <form action="{{ route('newsletter.unsubscribe.confirm', ['token' => $token]) }}" method="post" class="mt-6">
                @csrf
                <button type="submit" class="rounded bg-[var(--color-primary)] px-5 py-2 font-semibold text-white hover:opacity-90">Yes, unsubscribe me</button>
            </form>
        @elseif ($state === 'invalid')
            <h1 class="text-3xl font-bold">Link not valid</h1>
            <p class="mt-3 opacity-80">This unsubscribe link is not valid. It may be incomplete; try opening it again from the email.</p>
        @else
            <h1 class="text-3xl font-bold">Newsletter</h1>
            <p class="mt-3 opacity-80">Get the top stories from {{ $site->name ?? config('app.name') }} in your inbox. Free, and you can unsubscribe at any time.</p>

            @error('email')
                <p class="mt-6 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $message }}</p>
            @enderror

            <x-theme::newsletter-box id="newsletter-page-email" title="Your email" text="" class="mt-8" />
        @endif
    </div>
@endsection
