@props(['article'])

<p {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-x-2 text-gray-500']) }}>
    @if ($article->author)
        <span>By <a href="{{ $article->author->url() }}" class="font-medium text-gray-800 hover:underline">{{ $article->author->name }}</a></span>
        <span aria-hidden="true">·</span>
    @endif
    <x-theme::time-ago :date="$article->published_at" />
    @if ($article->reading_time)
        <span aria-hidden="true">·</span>
        <span>{{ $article->reading_time }} min read</span>
    @endif
</p>
