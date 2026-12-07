{{-- width/height give the browser the image's shape before it loads (no layout shift); CSS sets the real size.
     The eager image is the page's main (LCP) image, so it is fetched first. --}}
@props(['src' => null, 'alt' => '', 'class' => '', 'loading' => 'lazy', 'width' => 1200, 'height' => 675])

@if ($src)
    <img src="{{ $src }}" alt="{{ $alt }}" width="{{ $width }}" height="{{ $height }}"
         loading="{{ $loading }}" decoding="{{ $loading === 'eager' ? 'auto' : 'async' }}"
         @if ($loading === 'eager') fetchpriority="high" @endif
         class="{{ $class }}">
@endif
