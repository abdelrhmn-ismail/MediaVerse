@extends('theme::layouts.app')

@section('content')
    <article>
        <header class="relative isolate overflow-hidden">
            <div class="absolute inset-0 -z-10">
                @if ($article->imageUrl())
                    <x-theme::image :src="$article->imageUrl()" :alt="$article->featured_image_alt ?: $article->title" loading="eager" sizes="100vw" class="h-full w-full object-cover" />
                @else
                    <div class="h-full w-full bg-gradient-to-br from-[var(--color-primary)] via-zinc-900 to-[var(--color-accent)]"></div>
                @endif
                <div class="absolute inset-0 bg-gradient-to-t from-zinc-950 via-zinc-950/75 to-zinc-950/20"></div>
            </div>

            <div class="mx-auto max-w-5xl px-4 pt-24 pb-10 md:pt-48">
                <x-theme::breadcrumbs :items="array_values(array_filter([
                    $article->category->parent ? [$article->category->parent->name, $article->category->parent->url()] : null,
                    [$article->category->name, $article->category->url()],
                ]))" />

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <x-theme::platform-chip :category="$article->category" />
                    <x-theme::review-badge :article="$article" />
                    @if ($article->is_sponsored)
                        <span class="rounded-md bg-yellow-400 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider text-black">Sponsored</span>
                    @endif
                </div>

                <x-theme::developing-badge :article="$article" class="mt-3" />
                <h1 class="mt-4 font-display text-4xl md:text-6xl font-bold leading-[1.05]">{{ $article->title }}</h1>
                @if ($article->subtitle ?: $article->excerpt)
                    <p class="mt-4 max-w-3xl text-lg md:text-xl text-zinc-300">{{ $article->subtitle ?: $article->excerpt }}</p>
                @endif
                <x-theme::byline :article="$article" class="mt-5 text-sm" />
            </div>
        </header>

        @if ($article->featured_image_caption || $article->featured_image_credit)
            <p class="mx-auto max-w-3xl px-4 text-xs text-zinc-500">
                {{ $article->featured_image_caption }}
                @if ($article->featured_image_credit) (<x-theme::image-credit :article="$article" />) @endif
            </p>
        @endif

        <div class="mx-auto max-w-3xl px-4">
            <div class="prose-dark mt-8">
                {!! $article->bodyHtml() !!}
            </div>

            <div class="mt-10 space-y-6 rounded-2xl bg-zinc-900/70 p-5 ring-1 ring-white/10">
                <x-theme::tag-list :tags="$article->tags" />
                <x-theme::share-buttons :url="$meta['canonical'] ?? url()->current()" :title="$article->title" />
            </div>

            @isset($comments)
                <x-theme::comments :comments="$comments" tone="dark" class="mt-12 rounded-2xl bg-zinc-900/70 p-5 ring-1 ring-white/10" />
            @endisset
        </div>
    </article>

    <div class="mx-auto max-w-7xl px-4 pt-14 space-y-14">
        @include('theme::sections.trending')
        @include('theme::sections.related')
    </div>
@endsection
