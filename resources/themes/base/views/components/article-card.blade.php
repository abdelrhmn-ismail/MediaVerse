@props(['article', 'variant' => 'default', 'showExcerpt' => true])

@if ($variant === 'compact')
    <article class="py-3 border-b border-gray-100 last:border-0">
        <h3 class="font-semibold leading-snug"><a href="{{ $article->url() }}" class="hover:text-[var(--color-primary)]">{{ $article->title }}</a></h3>
        <x-theme::time-ago :date="$article->published_at" class="text-xs text-gray-500" />
    </article>
@elseif ($variant === 'horizontal')
    <article class="flex gap-4 py-4 border-b border-gray-100 last:border-0">
        @if ($article->imageUrl())
            <a href="{{ $article->url() }}" class="shrink-0 w-32 sm:w-48">
                <x-theme::image :src="$article->imageUrl()" :alt="$article->featured_image_alt ?: $article->title" class="w-full aspect-[16/10] object-cover rounded" />
            </a>
        @endif
        <div class="min-w-0">
            <a href="{{ $article->category->url() }}" class="text-xs font-semibold uppercase tracking-wide text-[var(--color-primary)]">{{ $article->category->name }}</a>
            <h3 class="mt-1 text-lg font-semibold leading-snug"><a href="{{ $article->url() }}" class="hover:text-[var(--color-primary)]">{{ $article->title }}</a></h3>
            @if ($showExcerpt && $article->excerpt)
                <p class="mt-1 text-sm text-gray-600 line-clamp-2">{{ $article->excerpt }}</p>
            @endif
            <x-theme::byline :article="$article" class="mt-2 text-xs" />
        </div>
    </article>
@else
    <article class="flex flex-col">
        @if ($article->imageUrl())
            <a href="{{ $article->url() }}">
                <x-theme::image :src="$article->imageUrl()" :alt="$article->featured_image_alt ?: $article->title" class="w-full aspect-[16/9] object-cover rounded" />
            </a>
        @endif
        <a href="{{ $article->category->url() }}" class="mt-3 text-xs font-semibold uppercase tracking-wide text-[var(--color-primary)]">{{ $article->category->name }}</a>
        <h3 class="mt-1 text-lg font-semibold leading-snug"><a href="{{ $article->url() }}" class="hover:text-[var(--color-primary)]">{{ $article->title }}</a></h3>
        @if ($showExcerpt && $article->excerpt)
            <p class="mt-2 text-sm text-gray-600 line-clamp-3">{{ $article->excerpt }}</p>
        @endif
        <x-theme::byline :article="$article" class="mt-2 text-xs" />
    </article>
@endif
