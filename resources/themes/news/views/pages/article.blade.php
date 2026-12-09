@extends('theme::layouts.app')

@section('content')
    <article class="mx-auto max-w-3xl px-4 pt-8 pb-12">
        <header class="text-center">
            <x-theme::kicker :category="$article->category" />
            @if ($article->is_sponsored)
                <span class="ui ml-2 border border-[var(--ink)] px-2 py-0.5 text-[10px] uppercase tracking-widest">Sponsored</span>
            @endif
            <x-theme::developing-badge :article="$article" class="mt-3" />
            <h1 class="headline mt-3 text-4xl sm:text-5xl lg:text-6xl">{{ $article->title }}</h1>
            @if ($article->subtitle || $article->excerpt)
                <p class="mt-4 font-serif text-xl italic leading-relaxed text-[var(--ink-soft)]">{{ $article->subtitle ?: $article->excerpt }}</p>
            @endif
            <div class="mt-6 border-y border-[var(--rule)] py-3">
                <x-theme::byline :article="$article" class="justify-center" />
            </div>
        </header>

        @if ($article->imageUrl())
            <figure class="mt-8 -mx-4 sm:mx-0">
                <x-theme::image :src="$article->imageUrl()" :alt="$article->featured_image_alt ?: $article->title" loading="eager" class="w-full" />
                @if ($article->featured_image_caption || $article->featured_image_credit)
                    <figcaption class="mt-2 px-4 sm:px-0 font-serif text-sm italic text-[var(--muted)]">
                        {{ $article->featured_image_caption }}
                        @if ($article->featured_image_credit)
                            <span class="ui not-italic uppercase tracking-wider text-xs"><x-theme::image-credit :article="$article" /></span>
                        @endif
                    </figcaption>
                @endif
            </figure>
        @endif

        <div class="news-prose drop-cap mt-10">
            {!! $article->bodyHtml() !!}
        </div>

        <footer class="mt-10 space-y-5 border-t-4 border-double border-[var(--ink)] pt-6">
            <x-theme::tag-list :tags="$article->tags" />
            <x-theme::share-buttons :url="$meta['canonical'] ?? url()->current()" :title="$article->title" />
        </footer>

        @isset($comments)
            <x-theme::comments :comments="$comments" class="mt-12 border-t border-[var(--rule)] pt-8" />
        @endisset
    </article>

    <div class="mx-auto max-w-7xl px-4 pb-8 space-y-14">
        @include('theme::sections.most-read')
        @include('theme::sections.related-articles')
    </div>
@endsection
