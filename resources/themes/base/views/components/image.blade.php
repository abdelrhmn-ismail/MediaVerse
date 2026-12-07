{{-- loading="eager" marks the top image of a page (hero, article image): loaded first, with high priority. --}}
@props(['src' => null, 'alt' => '', 'class' => '', 'loading' => 'lazy', 'width' => null, 'height' => null])

@if ($src)
    <img src="{{ $src }}" alt="{{ $alt }}" loading="{{ $loading }}" decoding="{{ $loading === 'eager' ? 'auto' : 'async' }}"
         @if ($loading === 'eager') fetchpriority="high" @endif
         @if ($width) width="{{ $width }}" @endif
         @if ($height) height="{{ $height }}" @endif
         class="{{ $class }}">
@endif
