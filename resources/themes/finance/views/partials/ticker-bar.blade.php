{{--
    Market ticker strip.
    PLACEHOLDER values: static until the Markets module (phase 10) provides live quotes.
    Each item is a <x-theme::ticker-item />, so swapping in real data later only changes this file.
--}}
<div class="bg-gray-950 text-gray-100 text-xs">
    <div class="ticker mx-auto max-w-7xl px-4 flex items-center gap-6 overflow-x-auto whitespace-nowrap py-1.5">
        <span class="shrink-0 font-bold uppercase tracking-wider text-gray-400">Markets</span>
        <x-theme::ticker-item name="S&P 500" value="6,051.09" change="+0.42%" :up="true" />
        <x-theme::ticker-item name="Nasdaq" value="19,736.40" change="+0.71%" :up="true" />
        <x-theme::ticker-item name="Dow" value="44,642.52" change="-0.18%" :up="false" />
        <x-theme::ticker-item name="Gold" value="2,684.30" change="+0.95%" :up="true" />
        <x-theme::ticker-item name="Oil (WTI)" value="68.12" change="-1.24%" :up="false" />
        <x-theme::ticker-item name="BTC" value="99,812" change="+2.31%" :up="true" />
        <x-theme::ticker-item name="EUR/USD" value="1.0567" change="-0.09%" :up="false" />
    </div>
</div>
