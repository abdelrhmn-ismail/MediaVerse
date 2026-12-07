<nav id="site-menu" data-menu aria-label="Sections" class="hidden md:block bg-[var(--color-primary)] text-white">
    <ul class="mx-auto max-w-7xl px-2 md:px-4 flex flex-col md:flex-row md:flex-wrap md:items-center">
        <li><a href="/" class="block px-3 py-2.5 text-[13px] font-semibold uppercase tracking-wide hover:bg-black/15">Home</a></li>
        @foreach ($headerMenu ?? [] as $link)
            <li class="group relative">
                <a href="{{ $link->url }}" @if ($link->newTab) target="_blank" rel="noopener" @endif class="block px-3 py-2.5 text-[13px] font-semibold uppercase tracking-wide hover:bg-black/15">{{ $link->label }}</a>
                @if ($link->hasChildren())
                    <ul class="pl-4 pb-2 md:p-0 md:absolute md:left-0 md:top-full md:z-30 md:hidden md:group-hover:block md:group-focus-within:block md:min-w-52 md:bg-white md:text-gray-900 md:shadow-lg md:border md:border-gray-200">
                        @foreach ($link->children as $child)
                            <li><a href="{{ $child->url }}" @if ($child->newTab) target="_blank" rel="noopener" @endif class="block px-3 py-1.5 md:py-2 text-sm text-white/90 md:text-gray-800 hover:underline md:hover:bg-gray-50 md:hover:no-underline">{{ $child->label }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
