{{-- Newspaper story. Variants: lead, default, text, compact, horizontal. --}}
@props(['article', 'variant' => 'default', 'showExcerpt' => true])

@if ($variant === 'lead')
    <article>
        @if ($article->imageUrl())
            <a href="{{ $article->url() }}" class="block">
                <x-theme::image :src="$article->imageUrl()" :alt="$article->featured_image_alt ?: $article->title" loading="eager" class="w-full aspect-[16/9] object-cover" />
            </a>
        @endif
        <x-theme::kicker :category="$article->category" class="mt-4" />
        <h2 class="headline mt-1 text-3xl sm:text-4xl lg:text-5xl"><a href="{{ $article->url() }}" class="hover:underline decoration-1 underline-offset-4">{{ $article->title }}</a></h2>
        @if ($article->excerpt)
            <p class="mt-3 font-serif text-lg leading-relaxed text-[var(--ink-soft)]">{{ $article->excerpt }}</p>
        @endif
        <x-theme::byline :article="$article" class="mt-3" />
    </article>
@elseif ($variant === 'text')
    <article class="py-4 border-b border-[var(--rule)] last:border-0">
        <x-theme::kicker :category="$article->category" />
        <h3 class="headline mt-1 text-xl"><a href="{{ $article->url() }}" class="hover:underline decoration-1 underline-offset-4">{{ $article->title }}</a></h3>
        @if ($showExcerpt && $article->excerpt)
            <p class="mt-2 font-serif text-[15px] leading-relaxed text-[var(--ink-soft)] line-clamp-3">{{ $article->excerpt }}</p>
        @endif
        <x-theme::byline :article="$article" class="mt-2" />
    </article>
@elseif ($variant === 'compact')
    <article class="py-3 border-b border-[var(--rule)] last:border-0">
        <h3 class="headline text-base leading-snug"><a href="{{ $article->url() }}" class="hover:underline decoration-1 underline-offset-4">{{ $article->title }}</a></h3>
        <x-theme::time-ago :date="$article->published_at" class="ui text-xs text-[var(--muted)]" />
    </article>
@elseif ($variant === 'horizontal')
    <article class="flex gap-4 py-5 border-b border-[var(--rule)] last:border-0">
        <div class="min-w-0 flex-1">
            <x-theme::kicker :category="$article->category" />
            <h3 class="headline mt-1 text-xl sm:text-2xl"><a href="{{ $article->url() }}" class="hover:underline decoration-1 underline-offset-4">{{ $article->title }}</a></h3>
            @if ($showExcerpt && $article->excerpt)
                <p class="mt-2 font-serif leading-relaxed text-[var(--ink-soft)] line-clamp-2">{{ $article->excerpt }}</p>
            @endif
            <x-theme::byline :article="$article" class="mt-2" />
        </div>
        @if ($article->imageUrl())
            <a href="{{ $article->url() }}" class="shrink-0 w-28 sm:w-52">
                <x-theme::image :src="$article->imageUrl()" :alt="$article->featured_image_alt ?: $article->title" class="w-full aspect-[4/3] object-cover" />
            </a>
        @endif
    </article>
@else
    <article class="flex flex-col">
        @if ($article->imageUrl())
            <a href="{{ $article->url() }}">
                <x-theme::image :src="$article->imageUrl()" :alt="$article->featured_image_alt ?: $article->title" class="w-full aspect-[3/2] object-cover" />
            </a>
        @endif
        <x-theme::kicker :category="$article->category" class="mt-3" />
        <h3 class="headline mt-1 text-xl"><a href="{{ $article->url() }}" class="hover:underline decoration-1 underline-offset-4">{{ $article->title }}</a></h3>
        @if ($showExcerpt && $article->excerpt)
            <p class="mt-2 font-serif text-[15px] leading-relaxed text-[var(--ink-soft)] line-clamp-3">{{ $article->excerpt }}</p>
        @endif
        <x-theme::byline :article="$article" class="mt-2" />
    </article>
@endif
