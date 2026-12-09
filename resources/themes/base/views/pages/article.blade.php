@extends('theme::layouts.app')

@section('content')
    <article class="mx-auto max-w-3xl px-4 py-8">
        <x-theme::breadcrumbs :items="array_values(array_filter([
            $article->category->parent ? [$article->category->parent->name, $article->category->parent->url()] : null,
            [$article->category->name, $article->category->url()],
        ]))" />

        <header class="mt-4">
            <a href="{{ $article->category->url() }}" class="text-sm font-semibold uppercase tracking-wide text-[var(--color-primary)]">{{ $article->category->name }}</a>
            @if ($article->is_sponsored)
                <span class="ml-2 rounded bg-yellow-100 px-2 py-0.5 text-xs font-semibold text-yellow-800">Sponsored</span>
            @endif
            <x-theme::developing-badge :article="$article" class="mt-3" />
            <h1 class="mt-2 text-3xl sm:text-4xl font-bold leading-tight">{{ $article->title }}</h1>
            @if ($article->subtitle)
                <p class="mt-3 text-xl text-gray-600">{{ $article->subtitle }}</p>
            @endif
            <x-theme::byline :article="$article" class="mt-4 text-sm" />
        </header>

        @if ($article->imageUrl())
            <figure class="mt-6">
                <x-theme::image :src="$article->imageUrl()" :alt="$article->featured_image_alt ?: $article->title" loading="eager" class="w-full rounded" />
                @if ($article->featured_image_caption || $article->featured_image_credit)
                    <figcaption class="mt-2 text-sm text-gray-500">
                        {{ $article->featured_image_caption }}
                        @if ($article->featured_image_credit)
                            <span class="text-gray-400">(<x-theme::image-credit :article="$article" />)</span>
                        @endif
                    </figcaption>
                @endif
            </figure>
        @endif

        <div class="prose mt-8">
            {!! $article->bodyHtml() !!}
        </div>

        <div class="mt-8 space-y-6 border-t border-gray-200 pt-6">
            <x-theme::tag-list :tags="$article->tags" />
            <x-theme::share-buttons :url="$meta['canonical'] ?? url()->current()" :title="$article->title" />
        </div>

        @isset($comments)
            <x-theme::comments :comments="$comments" class="mt-12 border-t border-gray-200 pt-8" />
        @endisset
    </article>

    <div class="mx-auto max-w-6xl px-4 pb-8 space-y-12">
        @include('theme::sections.related-articles')
        @include('theme::sections.most-read')
    </div>
@endsection
