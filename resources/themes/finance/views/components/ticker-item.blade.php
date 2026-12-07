{{-- One instrument in the ticker strip. $item is one item of $markets['ticker']. --}}
@props(['item'])

<span class="inline-flex items-center gap-1.5">
    <span class="font-semibold text-white">{{ $item['name'] }}</span>
    <span class="tabular-nums">{{ $item['price'] }}</span>
    <x-theme::market-change :item="$item" tone="dark" />
</span>
