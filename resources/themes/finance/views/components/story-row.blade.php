@props(['article'])

{{-- Listing row: date/time column, kicker + headline + dek, thumbnail on the right. --}}
<article class="grid grid-cols-[1fr_auto] sm:grid-cols-[6.5rem_1fr_auto] gap-x-5 gap-y-1 py-5">
    <div class="hidden sm:block text-xs text-gray-500 leading-tight pt-1">
        @if ($article->published_at)
            <time datetime="{{ $article->published_at->toIso8601String() }}">
                <span class="block font-semibold text-gray-800">{{ $article->published_at->format('M j, Y') }}</span>
                <span class="tabular-nums">{{ $article->published_at->format('g:i A') }}</span>
            </time>
        @endif
    </div>
    <div class="min-w-0">
        <x-theme::kicker :category="$article->category" />
        <h3 class="headline mt-1 text-lg sm:text-xl"><a href="{{ $article->url() }}">{{ $article->title }}</a></h3>
        @if ($article->excerpt)
            <p class="mt-1.5 text-sm text-gray-600 line-clamp-2">{{ $article->excerpt }}</p>
        @endif
        <x-theme::byline :article="$article" class="mt-2 text-xs sm:hidden" />
        @if ($article->author)
            <p class="mt-2 hidden sm:block text-xs text-gray-500">By <a href="{{ $article->author->url() }}" class="font-semibold text-gray-800 hover:underline">{{ $article->author->name }}</a></p>
        @endif
    </div>
    @if ($article->imageUrl())
        <a href="{{ $article->url() }}" class="w-24 sm:w-40 shrink-0">
            <x-theme::image :src="$article->imageUrl()" :alt="$article->featured_image_alt ?: $article->title" class="w-full aspect-[16/10] object-cover" />
        </a>
    @endif
</article>
