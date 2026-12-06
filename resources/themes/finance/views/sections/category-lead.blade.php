{{-- Lead story of a category page: big image left, headline and dek right. --}}
<article class="grid gap-6 py-6 border-b border-gray-200 md:grid-cols-12">
    @if ($article->imageUrl())
        <a href="{{ $article->url() }}" class="md:col-span-7">
            <x-theme::image :src="$article->imageUrl()" :alt="$article->featured_image_alt ?: $article->title" loading="eager" class="w-full aspect-[16/9] object-cover" />
        </a>
    @endif
    <div class="{{ $article->imageUrl() ? 'md:col-span-5' : 'md:col-span-12' }} flex flex-col justify-center">
        <x-theme::kicker :category="$article->category" />
        <h2 class="headline mt-1 text-3xl"><a href="{{ $article->url() }}">{{ $article->title }}</a></h2>
        @if ($article->excerpt)
            <p class="mt-3 font-serif text-lg text-gray-600 leading-snug">{{ $article->excerpt }}</p>
        @endif
        <x-theme::byline :article="$article" class="mt-3 text-xs" />
    </div>
</article>
