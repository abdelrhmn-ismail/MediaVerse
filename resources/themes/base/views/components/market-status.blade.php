{{-- "Updated ..." line under market prices, with the "Demo prices" label when the prices are made up. --}}
@props(['markets'])

<p {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-500']) }}>
    @if ($markets['isDemo'])
        <span class="rounded bg-amber-100 px-1.5 py-0.5 font-semibold uppercase tracking-wide text-amber-800">Demo prices</span>
    @endif
    @if ($markets['updatedAt'])
        <span>Updated <time datetime="{{ $markets['updatedAt']->toIso8601String() }}">{{ $markets['updatedAt']->format('M j, H:i T') }}</time></span>
    @endif
    <span>Prices may be delayed. Not investment advice.</span>
</p>
