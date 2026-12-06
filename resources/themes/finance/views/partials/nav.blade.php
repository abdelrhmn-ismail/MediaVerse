<nav id="site-menu" data-menu aria-label="Sections" class="hidden md:block bg-[var(--color-primary)] text-white">
    <ul class="mx-auto max-w-7xl px-2 md:px-4 flex flex-col md:flex-row md:flex-wrap md:items-center">
        <li><a href="/" class="block px-3 py-2.5 text-[13px] font-semibold uppercase tracking-wide hover:bg-black/15">Home</a></li>
        @foreach ($menu ?? [] as $item)
            <li class="group relative">
                <a href="{{ $item->url() }}" class="block px-3 py-2.5 text-[13px] font-semibold uppercase tracking-wide hover:bg-black/15">{{ $item->name }}</a>
                @if ($item->children->isNotEmpty())
                    <ul class="pl-4 pb-2 md:p-0 md:absolute md:left-0 md:top-full md:z-30 md:hidden md:group-hover:block md:group-focus-within:block md:min-w-52 md:bg-white md:text-gray-900 md:shadow-lg md:border md:border-gray-200">
                        @foreach ($item->children as $child)
                            <li><a href="{{ $child->url() }}" class="block px-3 py-1.5 md:py-2 text-sm text-white/90 md:text-gray-800 hover:underline md:hover:bg-gray-50 md:hover:no-underline">{{ $child->name }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
