<nav id="site-menu" data-menu aria-label="Sections" class="hidden md:block">
    <div class="mx-auto max-w-7xl px-4">
        <ul class="double-rule flex flex-col md:flex-row md:flex-wrap md:justify-center ui text-sm font-semibold uppercase tracking-wider">
            <li><a href="/" class="block px-3 py-2.5 hover:text-[var(--color-primary)]">Front page</a></li>
            @foreach ($headerMenu ?? [] as $link)
                <li class="group relative">
                    <a href="{{ $link->url }}" @if ($link->newTab) target="_blank" rel="noopener" @endif class="block px-3 py-2.5 hover:text-[var(--color-primary)]">{{ $link->label }}</a>
                    @if ($link->hasChildren())
                        <ul class="pl-4 md:pl-0 md:absolute md:left-0 md:top-full md:z-20 md:hidden md:group-hover:block md:group-focus-within:block md:min-w-48 md:bg-[var(--paper)] md:border md:border-[var(--ink)] normal-case tracking-normal font-normal">
                            @foreach ($link->children as $child)
                                <li><a href="{{ $child->url }}" @if ($child->newTab) target="_blank" rel="noopener" @endif class="block px-3 py-2 hover:text-[var(--color-primary)]">{{ $child->label }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
            <li class="sm:hidden px-3 py-2">
                <form action="/search" method="get" role="search">
                    <label for="menu-search" class="sr-only">Search</label>
                    <input id="menu-search" type="search" name="q" placeholder="Search the paper…" class="w-full border border-[var(--ink)] bg-transparent px-3 py-1.5 normal-case tracking-normal font-normal">
                </form>
            </li>
        </ul>
    </div>
</nav>
