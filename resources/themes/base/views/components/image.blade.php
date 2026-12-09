{{-- One image of a page, used by every theme's cards, heroes and avatars.
     - width/height give the browser the image's shape before it loads (no layout shift); CSS sets the real size.
     - srcset: the smaller WebP copies made when the image was saved (or Unsplash's own sizes), so phones
       download a small file. "sizes" tells the browser how wide the image is shown; the default fits
       cards (lazy) and full-width heroes (eager). Pass your own when a theme shows it differently.
     - The eager image is the page's main (LCP) image: fetched first (fetchpriority="high") and, for the
       first one on the page, preloaded from the <head>. --}}
@props(['src' => null, 'alt' => '', 'class' => '', 'loading' => 'lazy', 'width' => 1200, 'height' => 675, 'sizes' => null, 'preload' => true])

@if ($src)
    @php($srcset = \Modules\Core\Media\ImageSizes::srcsetFor($src))
    @php($sizes = $sizes ?? ($loading === 'eager' ? '(min-width: 1024px) 900px, 100vw' : '(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw'))
    <img src="{{ $src }}" alt="{{ $alt }}" width="{{ $width }}" height="{{ $height }}"
         @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif
         loading="{{ $loading }}" decoding="{{ $loading === 'eager' ? 'auto' : 'async' }}"
         @if ($loading === 'eager') fetchpriority="high" @endif
         class="{{ $class }}">

    @if ($loading === 'eager' && $preload)
        @once
            @push('head')
                <link rel="preload" as="image" href="{{ $src }}" fetchpriority="high"
                      @if ($srcset) imagesrcset="{{ $srcset }}" imagesizes="{{ $sizes }}" @endif>
            @endpush
        @endonce
    @endif
@endif
