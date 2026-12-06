@props(['date' => null])

{{-- Time for today's stories ("3:20 PM"), date for older ones ("Dec 4"). --}}
@if ($date)
    <time datetime="{{ $date->toIso8601String() }}" title="{{ $date->format('F j, Y g:i A') }}" {{ $attributes->merge(['class' => 'tabular-nums']) }}>{{ $date->isToday() ? $date->format('g:i A') : $date->format('M j') }}</time>
@endif
