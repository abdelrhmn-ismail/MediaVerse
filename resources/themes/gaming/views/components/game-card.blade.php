{{-- Image card with the title on a gradient overlay. size: hero | lg | md | sm --}}
@props(['article', 'size' => 'md', 'eager' => false])

<article class="group relative overflow-hidden rounded-2xl bg-zinc-900 ring-1 ring-white/10 transition duration-300 hover:-translate-y-1 hover:ring-[var(--color-primary)] hover:shadow-[0_10px_40px_-10px_var(--color-primary)]">
    <div @class([
        'relative w-full',
        'aspect-[4/3] sm:aspect-[16/9] md:aspect-[21/9]' => $size === 'hero',
        'aspect-[16/10]' => $size === 'lg',
        'aspect-[4/3]' => $size === 'md',
        'aspect-[16/9]' => $size === 'sm',
    ])>
        @if ($article->imageUrl())
            <x-theme::image :src="$article->imageUrl()" :alt="$article->featured_image_alt ?: $article->title" :loading="$eager ? 'eager' : 'lazy'"
                            class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105" />
        @else
            <div class="absolute inset-0 bg-gradient-to-br from-[var(--color-primary)] via-zinc-800 to-[var(--color-accent)]"></div>
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-black via-black/60 to-transparent"></div>

        <div @class([
            'absolute inset-x-0 bottom-0 flex flex-col gap-2',
            'p-5 md:p-10' => $size === 'hero',
            'p-5' => $size === 'lg',
            'p-4' => in_array($size, ['md', 'sm'], true),
        ])>
            <div class="flex flex-wrap items-center gap-2">
                <x-theme::platform-chip :category="$article->category" />
                <x-theme::review-badge :article="$article" />
                @if ($article->is_breaking)
                    <span class="rounded-md bg-red-600 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider">Breaking</span>
                @endif
            </div>
            <h3 @class([
                'font-display font-bold leading-tight text-white drop-shadow',
                'text-3xl md:text-5xl max-w-4xl' => $size === 'hero',
                'text-2xl' => $size === 'lg',
                'text-lg' => $size === 'md',
                'text-base' => $size === 'sm',
            ])>
                <a href="{{ $article->url() }}" class="after:absolute after:inset-0">{{ $article->title }}</a>
            </h3>
            @if ($size === 'hero' && $article->excerpt)
                <p class="hidden md:block max-w-2xl text-zinc-300">{{ $article->excerpt }}</p>
            @endif
            <p class="text-xs text-zinc-400">
                <x-theme::time-ago :date="$article->published_at" />
                @if ($article->reading_time) · {{ $article->reading_time }} min @endif
            </p>
        </div>
    </div>
</article>
