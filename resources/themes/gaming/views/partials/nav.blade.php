<nav id="site-menu" data-menu aria-label="Main" class="hidden md:block border-b border-white/10 bg-zinc-900/60">
    <ul class="mx-auto max-w-7xl px-4 flex flex-col md:flex-row md:flex-wrap md:items-center md:gap-1 py-2 md:py-0">
        <li><a href="/" class="block px-3 py-3 text-sm font-semibold uppercase tracking-wide text-zinc-300 hover:text-white">Home</a></li>
        @foreach ($headerMenu ?? [] as $link)
            <li class="group relative">
                <a href="{{ $link->url }}" @if ($link->newTab) target="_blank" rel="noopener" @endif class="block px-3 py-3 text-sm font-semibold uppercase tracking-wide text-zinc-300 hover:text-white">{{ $link->label }}</a>
                @if ($link->hasChildren())
                    <ul class="pl-4 md:pl-0 md:absolute md:left-0 md:top-full md:z-30 md:hidden md:group-hover:block md:group-focus-within:block md:min-w-52 md:rounded-xl md:border md:border-white/10 md:bg-zinc-900 md:p-2 md:shadow-2xl">
                        @foreach ($link->children as $child)
                            <li><a href="{{ $child->url }}" @if ($child->newTab) target="_blank" rel="noopener" @endif class="block rounded-lg px-3 py-2 text-sm text-zinc-300 hover:bg-white/5 hover:text-white">{{ $child->label }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
        <li class="sm:hidden px-3 py-2">
            <form action="/search" method="get" role="search">
                <label for="menu-search" class="sr-only">Search</label>
                <input id="menu-search" type="search" name="q" placeholder="Search…" class="w-full rounded-full border border-white/10 bg-white/5 px-4 py-2 text-sm">
            </form>
        </li>
    </ul>
</nav>
