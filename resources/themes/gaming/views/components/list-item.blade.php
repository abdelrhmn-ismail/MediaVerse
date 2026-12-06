{{-- Wide row for listings (search, tag, author): thumbnail + text. --}}
@props(['article'])

<article class="group relative flex gap-4 rounded-2xl bg-zinc-900/70 p-3 ring-1 ring-white/10 transition hover:ring-[var(--color-primary)]">
    <div class="relative w-36 sm:w-56 shrink-0 overflow-hidden rounded-xl aspect-[16/10]">
        @if ($article->imageUrl())
            <x-theme::image :src="$article->imageUrl()" :alt="$article->featured_image_alt ?: $article->title" class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105" />
        @else
            <div class="absolute inset-0 bg-gradient-to-br from-[var(--color-primary)] to-[var(--color-accent)]"></div>
        @endif
    </div>
    <div class="min-w-0 py-1">
        <div class="flex flex-wrap items-center gap-2">
            <x-theme::platform-chip :category="$article->category" />
            <x-theme::review-badge :article="$article" />
        </div>
        <h3 class="mt-2 font-display text-lg sm:text-xl font-bold leading-snug">
            <a href="{{ $article->url() }}" class="after:absolute after:inset-0 group-hover:text-[var(--color-accent)]">{{ $article->title }}</a>
        </h3>
        @if ($article->excerpt)
            <p class="mt-1 hidden sm:block text-sm text-zinc-400 line-clamp-2">{{ $article->excerpt }}</p>
        @endif
        <x-theme::byline :article="$article" class="relative z-10 mt-2 text-xs" />
    </div>
</article>
