<nav id="site-menu" data-menu aria-label="Main" class="hidden md:block border-b border-gray-200 bg-gray-50">
    <ul class="mx-auto max-w-6xl px-4 flex flex-col md:flex-row md:flex-wrap md:items-center">
        <li><a href="/" class="block px-3 py-2.5 text-sm font-semibold hover:text-[var(--color-primary)]">Home</a></li>
        @foreach ($menu ?? [] as $item)
            <li class="group relative">
                <a href="{{ $item->url() }}" class="block px-3 py-2.5 text-sm font-semibold hover:text-[var(--color-primary)]">{{ $item->name }}</a>
                @if ($item->children->isNotEmpty())
                    <ul class="pl-4 md:pl-0 md:absolute md:left-0 md:top-full md:z-20 md:hidden md:group-hover:block md:group-focus-within:block md:min-w-48 md:bg-white md:shadow md:border md:border-gray-200">
                        @foreach ($item->children as $child)
                            <li><a href="{{ $child->url() }}" class="block px-3 py-2 text-sm hover:bg-gray-50">{{ $child->name }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
        <li class="sm:hidden px-3 py-2">
            <form action="/search" method="get" role="search">
                <label for="menu-search" class="sr-only">Search</label>
                <input id="menu-search" type="search" name="q" placeholder="Search…" class="w-full rounded border border-gray-300 px-3 py-1.5 text-sm">
            </form>
        </li>
    </ul>
</nav>
