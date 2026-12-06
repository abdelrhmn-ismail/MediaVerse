{{-- Most read, as a numbered strip. --}}
@if (isset($mostRead) && $mostRead->isNotEmpty())
    <section aria-labelledby="trending-heading">
        <x-theme::section-title title="Trending" id="trending-heading" />
        <ol class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($mostRead as $article)
                <li class="group relative flex gap-3 rounded-2xl bg-zinc-900/70 p-4 ring-1 ring-white/10 hover:ring-[var(--color-primary)]">
                    <span class="font-display text-5xl font-bold leading-none text-transparent bg-clip-text bg-gradient-to-b from-[var(--color-primary)] to-[var(--color-accent)]">{{ $loop->iteration }}</span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-zinc-500">{{ $article->category->name }}</p>
                        <a href="{{ $article->url() }}" class="mt-1 block font-semibold leading-snug after:absolute after:inset-0 group-hover:text-[var(--color-accent)]">{{ $article->title }}</a>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>
@endif
