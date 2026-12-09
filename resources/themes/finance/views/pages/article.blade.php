@extends('theme::layouts.app')

@section('content')
    <article class="mx-auto max-w-3xl px-4 pt-6 pb-10">
        <x-theme::breadcrumbs :items="array_values(array_filter([
            $article->category->parent ? [$article->category->parent->name, $article->category->parent->url()] : null,
            [$article->category->name, $article->category->url()],
        ]))" />

        <header class="mt-5">
            <x-theme::kicker :category="$article->category" />
            @if ($article->is_sponsored)
                <span class="ml-2 bg-amber-100 px-1.5 py-0.5 text-[11px] font-bold uppercase text-amber-800">Sponsored</span>
            @endif
            <x-theme::developing-badge :article="$article" class="mt-3" />
            <h1 class="headline mt-2 text-[2rem] sm:text-5xl sm:leading-[1.08]">{{ $article->title }}</h1>
            @if ($article->subtitle || $article->excerpt)
                <p class="mt-4 font-serif text-xl text-gray-600 leading-snug">{{ $article->subtitle ?: $article->excerpt }}</p>
            @endif

            <div class="mt-5 flex flex-col gap-3 border-y border-gray-200 py-3">
                <x-theme::byline :article="$article" :full="true" class="text-sm" />
                <x-theme::share-buttons :url="$meta['canonical'] ?? url()->current()" :title="$article->title" />
            </div>
        </header>

        @if ($article->imageUrl())
            <figure class="mt-6">
                <x-theme::image :src="$article->imageUrl()" :alt="$article->featured_image_alt ?: $article->title" loading="eager" class="w-full" />
                @if ($article->featured_image_caption || $article->featured_image_credit)
                    <figcaption class="mt-2 text-xs text-gray-500">
                        {{ $article->featured_image_caption }}
                        @if ($article->featured_image_credit)
                            <span class="uppercase tracking-wide text-gray-400"><x-theme::image-credit :article="$article" /></span>
                        @endif
                    </figcaption>
                @endif
            </figure>
        @endif

        <div class="prose mt-8">
            {!! $article->bodyHtml() !!}
        </div>

        <footer class="mt-10 space-y-5 border-t border-gray-900 pt-5">
            <x-theme::tag-list :tags="$article->tags" />
            <x-theme::share-buttons :url="$meta['canonical'] ?? url()->current()" :title="$article->title" />
            @if ($article->author)
                <div class="flex gap-4 bg-gray-50 p-4">
                    <x-theme::image :src="$article->author->avatarUrl()" :alt="$article->author->name" :width="112" :height="112" sizes="56px" class="w-14 h-14 rounded-full object-cover" />
                    <div>
                        <p class="text-sm"><a href="{{ $article->author->url() }}" class="font-bold hover:underline">{{ $article->author->name }}</a>
                            @if ($article->author->job_title)<span class="text-gray-500"> · {{ $article->author->job_title }}</span>@endif
                        </p>
                        @if ($article->author->bio)
                            <p class="mt-1 text-sm text-gray-600">{{ $article->author->bio }}</p>
                        @endif
                    </div>
                </div>
            @endif
        </footer>

        @isset($comments)
            <x-theme::comments :comments="$comments" class="mt-12 border-t border-gray-900 pt-6" />
        @endisset
    </article>

    <div class="mx-auto max-w-7xl px-4 space-y-12">
        @include('theme::sections.most-read')
        @include('theme::sections.related-articles')
    </div>
@endsection
