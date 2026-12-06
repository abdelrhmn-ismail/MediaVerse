@props(['category'])

<a href="{{ $category->url() }}" {{ $attributes->merge(['class' => 'kicker hover:underline']) }}>{{ $category->name }}</a>
