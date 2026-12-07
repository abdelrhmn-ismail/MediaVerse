{{-- Newspaper masthead: date line, big centered title, tagline, double rule. --}}
<header class="masthead">
    <div class="mx-auto max-w-7xl px-4">
        <div class="flex items-center justify-between gap-4 border-b border-[var(--rule)] py-2 text-xs uppercase tracking-widest text-[var(--muted)] ui">
            <time datetime="{{ now()->toDateString() }}">{{ now()->format('l, F j, Y') }}</time>
            <div class="flex items-center gap-3">
                <form action="/search" method="get" role="search" class="hidden sm:flex items-center">
                    <label for="header-search" class="sr-only">Search</label>
                    <input id="header-search" type="search" name="q" placeholder="Search" value="{{ request('q') }}"
                           class="w-40 border-b border-[var(--ink)] bg-transparent px-1 py-0.5 text-xs normal-case tracking-normal focus:outline-none">
                </form>
                <button type="button" data-menu-toggle aria-controls="site-menu" aria-expanded="false"
                        class="md:hidden border border-[var(--ink)] px-2 py-1 text-[var(--ink)]">Sections</button>
            </div>
        </div>

        <div class="py-5 sm:py-7 text-center border-b-4 border-double border-[var(--ink)] md:border-b-0">
            <a href="/" class="inline-block">
                @if (! empty($settings['branding']['logo']) && isset($media))
                    <img src="{{ $media($settings['branding']['logo']) }}" alt="{{ $site->name ?? config('app.name') }}" width="180" height="40" class="mx-auto h-14 sm:h-20 w-auto">
                @else
                    <span class="masthead-title">{{ $site->name ?? config('app.name') }}</span>
                @endif
            </a>
            @if (! empty($settings['branding']['tagline']))
                <p class="mt-2 font-serif italic text-[var(--muted)]">{{ $settings['branding']['tagline'] }}</p>
            @endif
        </div>
    </div>
</header>
