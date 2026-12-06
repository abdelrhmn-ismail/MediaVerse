@props(['article', 'full' => false])

<p {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-x-2 gap-y-1 text-gray-500']) }}>
    @if ($article->author)
        <span>By <a href="{{ $article->author->url() }}" class="font-semibold text-gray-900 hover:underline">{{ $article->author->name }}</a></span>
        <span aria-hidden="true" class="text-gray-300">|</span>
    @endif
    @if ($full && $article->published_at)
        <time datetime="{{ $article->published_at->toIso8601String() }}">Published {{ $article->published_at->format('M j, Y \a\t g:i A') }}</time>
    @else
        <x-theme::time-ago :date="$article->published_at" />
    @endif
    @if ($article->reading_time)
        <span aria-hidden="true" class="text-gray-300">|</span>
        <span>{{ $article->reading_time }} min read</span>
    @endif
</p>
