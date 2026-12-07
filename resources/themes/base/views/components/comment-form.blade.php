@props([
    'comments',        // $comments from the article page
    'parent' => null,  // the comment being replied to (null: a new comment)
    'tone' => 'light', // light | dark
])

@php
    $dark = $tone === 'dark';
    $id = $parent ? 'reply-'.$parent->id : 'comment';
    $field = 'w-full rounded border px-3 py-2 text-sm focus:outline-none focus:border-[var(--color-primary)] '
        .($dark ? 'border-white/20 bg-white/5 text-white placeholder:text-gray-500' : 'border-gray-300 bg-white text-gray-900');
    // Values typed before a failed send go back into the main form only.
    $old = fn (string $key): string => $parent ? '' : (string) old($key);
@endphp

<form action="{{ route('comments.store') }}" method="post" {{ $attributes->class('space-y-4') }}>
    @csrf
    <input type="hidden" name="article_id" value="{{ $comments['articleId'] }}">
    @if ($parent)
        <input type="hidden" name="parent_id" value="{{ $parent->id }}">
    @endif

    <div>
        <label for="{{ $id }}-body" class="block text-sm font-medium">{{ $parent ? 'Your reply' : 'Comment' }}</label>
        <textarea id="{{ $id }}-body" name="body" rows="{{ $parent ? 3 : 5 }}" required minlength="2" maxlength="{{ $comments['maxLength'] }}" class="mt-1 {{ $field }}">{{ $old('body') }}</textarea>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="{{ $id }}-name" class="block text-sm font-medium">Name</label>
            <input id="{{ $id }}-name" type="text" name="author_name" required maxlength="80" autocomplete="name" value="{{ $old('author_name') }}" class="mt-1 {{ $field }}">
        </div>
        <div>
            <label for="{{ $id }}-email" class="block text-sm font-medium">Email @unless ($comments['requireEmail'])<span class="font-normal opacity-60">(optional)</span>@endunless</label>
            <input id="{{ $id }}-email" type="email" name="author_email" @if ($comments['requireEmail']) required @endif maxlength="254" autocomplete="email" value="{{ $old('author_email') }}" class="mt-1 {{ $field }}">
        </div>
    </div>

    {{-- Honeypot: hidden from people, filled in by bots --}}
    <div style="position:absolute;left:-10000px" aria-hidden="true">
        <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
    </div>

    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
        <button type="submit" class="rounded bg-[var(--color-primary)] px-5 py-2 text-sm font-semibold text-white hover:opacity-90">{{ $parent ? 'Post reply' : 'Post comment' }}</button>
        <p class="text-xs opacity-60">
            Your email is never published.
            @if ($comments['moderated'])
                Comments are reviewed before they appear.
            @endif
        </p>
    </div>
</form>
