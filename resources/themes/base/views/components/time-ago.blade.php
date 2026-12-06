@props(['date' => null])

@if ($date)
    <time datetime="{{ $date->toIso8601String() }}" title="{{ $date->format('F j, Y g:i A') }}" {{ $attributes }}>{{ $date->diffForHumans() }}</time>
@endif
