{{-- Small red section label above a headline. --}}
@props(['category'])

<a href="{{ $category->url() }}" {{ $attributes->merge(['class' => 'kicker inline-block']) }}>{{ $category->name }}</a>
