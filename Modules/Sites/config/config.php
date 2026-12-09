<?php

declare(strict_types=1);

return [
    'name' => 'Sites',

    // Full-page cache of the public sites (Modules\Sites\Services\PageCacheService). Each site switches it
    // in Settings › General › Speed; this is the platform-wide switch (off in tests, see phpunit.xml).
    'page_cache' => [
        'enabled' => (bool) env('PAGE_CACHE', true),
        // Query parameters a cached page may have; any other one (search, previews) is never cached.
        'allowed_query' => ['page'],
        // Campaign tags that do not change the page: left out of the cache key (analytics still reads them).
        'ignored_query' => ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid', 'ref'],
    ],
];
