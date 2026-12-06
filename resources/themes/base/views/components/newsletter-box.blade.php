@props([
    'tone' => 'light',          // light | dark (on dark footers)
    'id' => 'newsletter-email', // unique per page when the box appears twice
    'title' => 'Newsletter',
    'text' => 'The top stories, straight to your inbox. Free, and you can unsubscribe at any time.',
])

@php($dark = $tone === 'dark')

<section aria-labelledby="{{ $id }}-title" {{ $attributes }}>
    <p id="{{ $id }}-title" class="font-semibold {{ $dark ? 'text-white' : 'text-current' }}">{{ $title }}</p>
    @if ($text !== '')
        <p class="mt-1 text-sm {{ $dark ? 'text-gray-400' : 'opacity-70' }}">{{ $text }}</p>
    @endif

    <form action="{{ route('newsletter.subscribe') }}" method="post" class="mt-3 flex max-w-md">
        @csrf
        <label for="{{ $id }}" class="sr-only">Email address</label>
        <input id="{{ $id }}" type="email" name="email" required maxlength="254" autocomplete="email" placeholder="you@example.com"
               value="{{ old('email') }}"
               class="min-w-0 flex-1 rounded-l border px-3 py-2 text-sm focus:outline-none focus:border-[var(--color-primary)] {{ $dark ? 'border-white/20 bg-white/5 text-white placeholder:text-gray-500' : 'border-gray-300 bg-white text-gray-900' }}">
        {{-- Honeypot: hidden from people, filled in by bots --}}
        <div style="position:absolute;left:-10000px" aria-hidden="true">
            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>
        <button type="submit" class="rounded-r bg-[var(--color-primary)] px-4 text-sm font-semibold text-white hover:opacity-90">Sign up</button>
    </form>
</section>
