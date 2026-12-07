{{--
    Prices of one group of $markets['groups'] as a table.
    <x-theme::market-table :items="$group['items']" :caption="$group['label']" />
    compact: name, price and change % only (home page overviews).
--}}
@props(['items' => [], 'caption' => 'Market', 'compact' => false])

<table {{ $attributes->merge(['class' => 'w-full text-sm']) }}>
    <caption class="sr-only">{{ $caption }} prices</caption>
    <thead>
        <tr class="border-b border-gray-300 text-xs uppercase tracking-wide text-gray-500">
            <th scope="col" class="py-2 pr-3 text-left font-semibold">Name</th>
            <th scope="col" class="py-2 px-3 text-right font-semibold">Price</th>
            @unless ($compact)
                <th scope="col" class="py-2 px-3 text-right font-semibold">Change</th>
            @endunless
            <th scope="col" class="py-2 pl-3 text-right font-semibold">Change %</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($items as $item)
            <tr class="border-b border-gray-100 last:border-0">
                <th scope="row" class="py-2 pr-3 text-left font-semibold">
                    {{ $item['name'] }}
                    @if (! $compact && $item['name'] !== $item['symbol'])
                        <span class="ml-1 text-xs font-normal text-gray-500">{{ $item['symbol'] }}</span>
                    @endif
                </th>
                <td class="py-2 px-3 text-right tabular-nums">{{ $item['price'] ?? '—' }}</td>
                @unless ($compact)
                    <td class="py-2 px-3 text-right"><x-theme::market-change :item="$item" show="change" /></td>
                @endunless
                <td class="py-2 pl-3 text-right"><x-theme::market-change :item="$item" /></td>
            </tr>
        @endforeach
    </tbody>
</table>
