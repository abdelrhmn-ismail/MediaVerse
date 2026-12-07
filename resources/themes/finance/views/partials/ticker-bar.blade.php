{{--
    Market ticker strip under the masthead: $markets['ticker'] from the Markets module.
    Nothing is shown when the site has markets or the ticker turned off.
--}}
@if (! empty($markets['ticker']))
    <section aria-label="Market prices" class="border-b border-gray-800 bg-gray-950 text-gray-100 text-xs">
        <div class="ticker mx-auto max-w-7xl px-4 flex items-center gap-6 overflow-x-auto whitespace-nowrap py-1.5">
            @if ($markets['page'])
                <a href="{{ $markets['url'] }}" class="shrink-0 font-bold uppercase tracking-wider text-gray-400 hover:text-white">Markets</a>
            @else
                <span class="shrink-0 font-bold uppercase tracking-wider text-gray-400">Markets</span>
            @endif

            <ul class="flex items-center gap-6">
                @foreach ($markets['ticker'] as $item)
                    <li class="shrink-0"><x-theme::ticker-item :item="$item" /></li>
                @endforeach
            </ul>

            @if ($markets['isDemo'])
                <span class="ml-auto shrink-0 border border-amber-400/40 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-amber-300">Demo prices</span>
            @endif
        </div>
    </section>
@endif
