<?php

declare(strict_types=1);

/*
| Site media (images, videos, files uploaded in the admin).
| Every upload goes through Modules\Core\Support\SiteMedia: never call Storage directly for site media.
*/
return [
    // "public" while developing; "r2" (Cloudflare R2, config/filesystems.php) in production.
    // On R2 files get "Cache-Control: public, max-age=31536000, immutable" and their content type
    // (SiteMedia::writeOptions()); public URLs start with R2_PUBLIC_URL.
    'disk' => env('MEDIA_DISK', 'public'),

    'images' => [
        // Uploaded images are converted to WebP with Intervention Image (smaller files, faster pages,
        // better Core Web Vitals). Photos: quality 90, no visible difference. PNG graphics: lossless.
        'format' => 'webp',
        'quality' => (int) env('MEDIA_WEBP_QUALITY', 90),
        // Wider images are scaled down to this width (enough for a full-width article image on retina).
        'max_width' => (int) env('MEDIA_IMAGE_MAX_WIDTH', 2000),
        'accepted' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif'],
        'max_kb' => (int) env('MEDIA_IMAGE_MAX_KB', 10240),
    ],

    'videos' => [
        'accepted' => ['video/mp4', 'video/webm'],
        'max_kb' => (int) env('MEDIA_VIDEO_MAX_KB', 102400),
    ],
];
