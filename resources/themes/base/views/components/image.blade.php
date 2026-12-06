@props(['src' => null, 'alt' => '', 'class' => '', 'loading' => 'lazy', 'width' => null, 'height' => null])

@if ($src)
    <img src="{{ $src }}" alt="{{ $alt }}" loading="{{ $loading }}" decoding="async"
         @if ($width) width="{{ $width }}" @endif
         @if ($height) height="{{ $height }}" @endif
         class="{{ $class }}">
@endif
