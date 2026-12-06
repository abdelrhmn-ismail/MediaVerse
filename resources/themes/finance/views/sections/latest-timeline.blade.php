<section aria-labelledby="latest-news" class="lg:col-span-3 lg:border-l lg:border-gray-200 lg:pl-6">
    <x-theme::section-heading title="Latest news" id="latest-news" />
    <ol class="mt-2 relative border-l border-gray-200 ml-1">
        @foreach ($latest->take(8) as $article)
            <li class="relative pl-4 pb-3">
                <span class="absolute -left-[4.5px] top-1.5 h-2 w-2 rounded-full bg-[var(--color-primary)]" aria-hidden="true"></span>
                <x-theme::timestamp :date="$article->published_at" class="block text-[11px] font-semibold text-[var(--color-accent)]" />
                <a href="{{ $article->url() }}" class="mt-0.5 block text-sm font-semibold leading-snug hover:underline">{{ $article->title }}</a>
            </li>
        @endforeach
    </ol>
    <a href="/search" class="mt-1 inline-block text-xs font-semibold text-[var(--color-primary)] hover:underline">Search all news →</a>
</section>
