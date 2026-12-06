@if ($featured->isNotEmpty())
    @php($lead = $featured->first())
    <section aria-label="Top stories" class="grid gap-8 lg:grid-cols-3">
        <article class="lg:col-span-2">
            @if ($lead->imageUrl())
                <a href="{{ $lead->url() }}">
                    <x-theme::image :src="$lead->imageUrl()" :alt="$lead->featured_image_alt ?: $lead->title" loading="eager" class="w-full aspect-[16/9] object-cover rounded" />
                </a>
            @endif
            <a href="{{ $lead->category->url() }}" class="mt-4 inline-block text-xs font-semibold uppercase tracking-wide text-[var(--color-primary)]">{{ $lead->category->name }}</a>
            <h1 class="mt-1 text-3xl font-bold leading-tight"><a href="{{ $lead->url() }}" class="hover:text-[var(--color-primary)]">{{ $lead->title }}</a></h1>
            @if ($lead->excerpt)
                <p class="mt-3 text-gray-600">{{ $lead->excerpt }}</p>
            @endif
            <x-theme::byline :article="$lead" class="mt-3 text-sm" />
        </article>

        <div class="flex flex-col gap-6">
            @foreach ($featured->skip(1)->take(3) as $article)
                <x-theme::article-card :article="$article" variant="default" :show-excerpt="false" />
            @endforeach
        </div>
    </section>
@endif
