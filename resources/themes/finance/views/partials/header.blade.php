@php($siteName = $site->name ?? config('app.name'))
<header class="border-b border-gray-200">
    <div class="mx-auto max-w-7xl px-4 py-3 flex items-center gap-4">
        <button type="button" data-menu-toggle aria-controls="site-menu" aria-expanded="false"
                class="md:hidden -ml-1 p-1.5 text-gray-700" aria-label="Open sections menu">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>

        <a href="/" class="flex items-baseline gap-3 shrink-0">
            @if (! empty($settings['branding']['logo']) && isset($media))
                <img src="{{ $media($settings['branding']['logo']) }}" alt="{{ $siteName }}" width="180" height="40" class="h-8 w-auto">
            @else
                <span class="font-serif text-3xl font-bold tracking-tight text-gray-950">{{ $siteName }}</span>
            @endif
        </a>

        <div class="hidden lg:block border-l border-gray-300 pl-4 text-xs leading-tight text-gray-500">
            @if (! empty($settings['branding']['tagline']))
                <p class="font-medium text-gray-700">{{ $settings['branding']['tagline'] }}</p>
            @endif
            <p>{{ now()->format('l, F j, Y') }}</p>
        </div>

        <div class="ml-auto flex items-center gap-2">
            <form id="masthead-search" action="/search" method="get" role="search" class="hidden sm:flex">
                <label for="header-search" class="sr-only">Search</label>
                <input id="header-search" type="search" name="q" placeholder="Search news, topics…" value="{{ request('q') }}"
                       class="w-56 border border-gray-300 px-3 py-1.5 text-sm focus:outline-none focus:border-[var(--color-primary)]">
                <button type="submit" class="bg-[var(--color-primary)] px-3 text-sm font-semibold text-white">Search</button>
            </form>
            <a href="/search" class="sm:hidden p-1.5 text-gray-700" aria-label="Search">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            </a>
        </div>
    </div>
</header>
