<?php

declare(strict_types=1);

/*
| Site media (images, videos, files uploaded in the admin).
| Every upload goes through Modules\Core\Support\SiteMedia: never call Storage directly for site media.
*/
return [
    // "public" (this server) until Cloudflare R2 is switched on in the platform admin
    // (Integrations › Storage), which sets "r2" here on every request. Tests always use "public".
    // On R2 files get "Cache-Control: public, max-age=31536000, immutable" and their content type
    // (SiteMedia::writeOptions()); public URLs start with the bucket's public address.
    'disk' => 'public',

    'images' => [
        // Uploaded images are converted to WebP with Intervention Image (smaller files, faster pages,
        // better Core Web Vitals). Photos: quality 90, no visible difference. PNG graphics: lossless.
        'format' => 'webp',
        'quality' => (int) env('MEDIA_WEBP_QUALITY', 90),
        // Wider images are scaled down to this width (enough for a full-width article image on retina).
        'max_width' => (int) env('MEDIA_IMAGE_MAX_WIDTH', 2000),
        'accepted' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif'],
        'max_kb' => (int) env('MEDIA_IMAGE_MAX_KB', 10240),
        // Smaller WebP copies made when an image is saved, for srcset (Modules\Core\Media\ImageSizes):
        // "x.webp" gets "x.w480.webp", "x.w800.webp", "x.w1200.webp". php artisan media:sizes makes them
        // for images saved before. Hot-linked Unsplash photos use Unsplash's own "w" parameter instead.
        'sizes' => [480, 800, 1200],
        'sizes_quality' => 80,
    ],

    'videos' => [
        'accepted' => ['video/mp4', 'video/webm'],
        'max_kb' => (int) env('MEDIA_VIDEO_MAX_KB', 102400),
    ],
];
