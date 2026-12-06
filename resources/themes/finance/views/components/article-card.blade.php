@props(['article', 'variant' => 'default', 'showExcerpt' => true])

{{--
    Variants:
    - lead: big image + big serif headline + dek (home / category lead story)
    - default: image on top, headline, dek
    - headline: text only, small serif headline (dense lists)
    - compact: headline + time (most read, timelines)
    - horizontal: small image left, text right (listings)
--}}
@if ($variant === 'lead')
    <article>
        @if ($article->imageUrl())
            <a href="{{ $article->url() }}" class="block">
                <x-theme::image :src="$article->imageUrl()" :alt="$article->featured_image_alt ?: $article->title" loading="eager" class="w-full aspect-[16/9] object-cover" />
            </a>
        @endif
        <x-theme::kicker :category="$article->category" class="mt-3 inline-block" />
        <h2 class="headline mt-1 text-3xl sm:text-[2.5rem] sm:leading-[1.1]"><a href="{{ $article->url() }}">{{ $article->title }}</a></h2>
        @if ($article->excerpt)
            <p class="mt-3 font-serif text-lg text-gray-600 leading-snug">{{ $article->excerpt }}</p>
        @endif
        <x-theme::byline :article="$article" class="mt-3 text-xs" />
    </article>
@elseif ($variant === 'headline')
    <article class="py-3 border-b border-gray-200 last:border-0">
        <h3 class="headline text-[1.0625rem]"><a href="{{ $article->url() }}">{{ $article->title }}</a></h3>
        @if ($showExcerpt && $article->excerpt)
            <p class="mt-1 text-sm text-gray-600 line-clamp-2">{{ $article->excerpt }}</p>
        @endif
    </article>
@elseif ($variant === 'compact')
    <article class="py-2.5 border-b border-gray-200 last:border-0">
        <h3 class="headline text-base"><a href="{{ $article->url() }}">{{ $article->title }}</a></h3>
        <x-theme::timestamp :date="$article->published_at" class="text-xs text-gray-500" />
    </article>
@elseif ($variant === 'horizontal')
    <article class="flex gap-4 py-4 border-b border-gray-200 last:border-0">
        <div class="min-w-0 flex-1">
            <x-theme::kicker :category="$article->category" />
            <h3 class="headline mt-1 text-lg sm:text-xl"><a href="{{ $article->url() }}">{{ $article->title }}</a></h3>
            @if ($showExcerpt && $article->excerpt)
                <p class="mt-1 text-sm text-gray-600 line-clamp-2">{{ $article->excerpt }}</p>
            @endif
            <x-theme::byline :article="$article" class="mt-2 text-xs" />
        </div>
        @if ($article->imageUrl())
            <a href="{{ $article->url() }}" class="shrink-0 w-28 sm:w-44">
                <x-theme::image :src="$article->imageUrl()" :alt="$article->featured_image_alt ?: $article->title" class="w-full aspect-[16/10] object-cover" />
            </a>
        @endif
    </article>
@else
    <article class="flex flex-col">
        @if ($article->imageUrl())
            <a href="{{ $article->url() }}">
                <x-theme::image :src="$article->imageUrl()" :alt="$article->featured_image_alt ?: $article->title" class="w-full aspect-[16/9] object-cover" />
            </a>
        @endif
        <x-theme::kicker :category="$article->category" class="mt-2.5" />
        <h3 class="headline mt-1 text-lg"><a href="{{ $article->url() }}">{{ $article->title }}</a></h3>
        @if ($showExcerpt && $article->excerpt)
            <p class="mt-1.5 text-sm text-gray-600 line-clamp-2">{{ $article->excerpt }}</p>
        @endif
        <x-theme::byline :article="$article" class="mt-2 text-xs" />
    </article>
@endif
