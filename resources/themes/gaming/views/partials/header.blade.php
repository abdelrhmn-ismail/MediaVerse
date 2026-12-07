<header class="sticky top-0 z-40 border-b border-white/10 bg-zinc-950/85 backdrop-blur">
    <div class="mx-auto max-w-7xl px-4 h-16 flex items-center gap-4">
        <a href="/" class="flex items-center gap-2 shrink-0">
            @if (! empty($settings['branding']['logo_dark'] ?? $settings['branding']['logo'] ?? null) && isset($media))
                <img src="{{ $media($settings['branding']['logo_dark'] ?? $settings['branding']['logo']) }}" alt="{{ $site->name ?? config('app.name') }}" width="180" height="40" class="h-9 w-auto">
            @else
                <span class="grid place-items-center w-9 h-9 rounded-lg bg-gradient-to-br from-[var(--color-primary)] to-[var(--color-accent)] font-display text-xl text-white">{{ mb_substr($site->name ?? 'G', 0, 1) }}</span>
                <span class="font-display text-2xl uppercase tracking-wider">{{ $site->name ?? config('app.name') }}</span>
            @endif
        </a>

        @if (! empty($settings['branding']['tagline']))
            <p class="hidden lg:block text-xs uppercase tracking-widest text-zinc-500">{{ $settings['branding']['tagline'] }}</p>
        @endif

        <form action="/search" method="get" role="search" class="ml-auto hidden sm:block">
            <label for="header-search" class="sr-only">Search</label>
            <input id="header-search" type="search" name="q" placeholder="Search games, news, guides…" value="{{ request('q') }}"
                   class="w-64 rounded-full border border-white/10 bg-white/5 px-4 py-2 text-sm placeholder-zinc-500 focus:outline-none focus:border-[var(--color-primary)] focus:ring-2 focus:ring-[var(--color-primary)]/40">
        </form>

        <button type="button" data-menu-toggle aria-controls="site-menu" aria-expanded="false"
                class="ml-auto sm:ml-0 md:hidden rounded-lg border border-white/15 px-3 py-1.5 text-sm font-semibold">
            Menu
        </button>
    </div>
</header>
