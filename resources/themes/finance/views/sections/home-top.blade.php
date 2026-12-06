{{-- Top of the home page: lead story | top stories | latest news timeline. --}}
<div class="grid gap-8 lg:grid-cols-12">
    <div class="lg:col-span-6">
        @if ($lead = $featured->first())
            <x-theme::article-card :article="$lead" variant="lead" />
        @endif
    </div>

    <section aria-labelledby="top-stories" class="lg:col-span-3 lg:border-l lg:border-gray-200 lg:pl-6">
        <x-theme::section-heading title="Top stories" id="top-stories" />
        <div class="mt-1">
            @foreach ($featured->skip(1) as $article)
                @if ($loop->first && $article->imageUrl())
                    <article class="py-3 border-b border-gray-200">
                        <a href="{{ $article->url() }}" class="block">
                            <x-theme::image :src="$article->imageUrl()" :alt="$article->featured_image_alt ?: $article->title" class="w-full aspect-[16/9] object-cover" />
                        </a>
                        <x-theme::kicker :category="$article->category" class="mt-2 inline-block" />
                        <h3 class="headline mt-0.5 text-lg"><a href="{{ $article->url() }}">{{ $article->title }}</a></h3>
                    </article>
                @else
                    <x-theme::article-card :article="$article" variant="headline" :show-excerpt="false" />
                @endif
            @endforeach
        </div>
    </section>

    @include('theme::sections.latest-timeline')
</div>
