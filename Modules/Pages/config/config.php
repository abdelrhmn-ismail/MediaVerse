<?php

declare(strict_types=1);

return [
    'name' => 'Pages',

    /*
    | Paths a page can never use as its slug: other site routes ("/search", "/feed", ...)
    | and central paths. The public page route ("/{slug}") also skips them.
    */
    'reserved_slugs' => [
        'admin', 'api', 'author', 'feed', 'filament', 'home', 'livewire', 'login', 'logout',
        'markets', 'newsletter', 'news-sitemap', 'register', 'robots', 'search', 'sitemap', 'storage', 'tag', 'up',
    ],
];
