<?php

declare(strict_types=1);

namespace Modules\Core\Listeners;

use Modules\Core\Support\ContentCache;

/**
 * Site content was saved or deleted (article, category, tag, author, SEO data):
 * the site's cached pages, sitemaps and feeds are rebuilt on their next request.
 * Each module maps its own model events to this listener in its EventServiceProvider.
 */
class FlushContentCache
{
    public function handle(): void
    {
        ContentCache::flush();
    }
}
