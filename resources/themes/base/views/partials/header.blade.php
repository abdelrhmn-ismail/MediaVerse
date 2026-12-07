@php($siteName = $site->name ?? config('app.name'))
<header class="border-b border-gray-200">
    <div class="mx-auto max-w-6xl px-4 py-4 flex items-center gap-4">
        <a href="/" class="flex items-center gap-3 shrink-0">
            @if (! empty($settings['branding']['logo']) && isset($media))
                <img src="{{ $media($settings['branding']['logo']) }}" alt="{{ $siteName }}" width="180" height="40" class="h-9 w-auto">
            @else
                <span class="text-2xl font-bold text-[var(--color-primary)]">{{ $siteName }}</span>
            @endif
        </a>

        @if (! empty($settings['branding']['tagline']))
            <p class="hidden md:block text-sm text-gray-500">{{ $settings['branding']['tagline'] }}</p>
        @endif

        <form action="/search" method="get" role="search" class="ml-auto hidden sm:flex">
            <label for="header-search" class="sr-only">Search</label>
            <input id="header-search" type="search" name="q" placeholder="Search…" value="{{ request('q') }}"
                   class="w-48 rounded-l border border-gray-300 px-3 py-1.5 text-sm focus:outline-none focus:border-[var(--color-primary)]">
            <button type="submit" class="rounded-r bg-[var(--color-primary)] px-3 text-sm text-white">Go</button>
        </form>

        <button type="button" data-menu-toggle aria-controls="site-menu" aria-expanded="false"
                class="ml-auto sm:ml-0 md:hidden rounded border border-gray-300 px-3 py-1.5 text-sm">
            Menu
        </button>
    </div>
</header>
