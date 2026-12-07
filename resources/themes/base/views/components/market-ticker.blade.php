{{--
    Ticker bar of market prices: $markets['ticker'] (empty when the site has the ticker off).
    <x-theme::market-ticker :markets="$markets ?? null" />
--}}
@props(['markets' => null])

@if (! empty($markets['ticker']))
    <section aria-label="Market prices" {{ $attributes->merge(['class' => 'bg-gray-950 text-gray-100 text-xs']) }}>
        <div class="ticker mx-auto max-w-7xl px-4 flex items-center gap-6 overflow-x-auto whitespace-nowrap py-1.5">
            @if ($markets['page'])
                <a href="{{ $markets['url'] }}" class="shrink-0 font-bold uppercase tracking-wider text-gray-400 hover:text-white">Markets</a>
            @else
                <span class="shrink-0 font-bold uppercase tracking-wider text-gray-400">Markets</span>
            @endif

            <ul class="flex items-center gap-6">
                @foreach ($markets['ticker'] as $item)
                    <li class="shrink-0 inline-flex items-center gap-1.5">
                        <span class="font-semibold text-white">{{ $item['name'] }}</span>
                        <span class="tabular-nums">{{ $item['price'] }}</span>
                        <x-theme::market-change :item="$item" tone="dark" />
                    </li>
                @endforeach
            </ul>

            @if ($markets['isDemo'])
                <span class="shrink-0 rounded bg-amber-400/20 px-1.5 py-0.5 font-semibold uppercase tracking-wide text-amber-300">Demo prices</span>
            @endif
        </div>
    </section>
@endif
