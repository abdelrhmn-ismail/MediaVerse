{{-- How much an instrument moved: green and ▲ when up, red and ▼ when down. $item is one item of $markets. --}}
@props([
    'item',
    'tone' => 'light',   // light | dark (on a dark bar)
    'show' => 'percent', // percent | change
])

@php($value = $show === 'change' ? $item['change'] : $item['changePercent'])
@php($dark = $tone === 'dark')

@if ($value === null)
    <span {{ $attributes->merge(['class' => 'tabular-nums '.($dark ? 'text-gray-400' : 'text-gray-500')]) }}>—</span>
@else
    <span {{ $attributes->merge(['class' => 'tabular-nums font-semibold '.match ($item['direction']) {
        'up' => $dark ? 'text-emerald-400' : 'text-emerald-700',
        'down' => $dark ? 'text-red-400' : 'text-red-700',
        default => $dark ? 'text-gray-300' : 'text-gray-600',
    }]) }}>
        @if ($item['direction'] !== 'flat')
            <span aria-hidden="true">{{ $item['direction'] === 'up' ? '▲' : '▼' }}</span>
            <span class="sr-only">{{ $item['direction'] === 'up' ? 'up' : 'down' }}</span>
        @endif
        {{ $value }}
    </span>
@endif
