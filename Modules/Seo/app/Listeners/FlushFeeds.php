<?php

declare(strict_types=1);

namespace Modules\Seo\Listeners;

use Modules\Seo\Support\FeedCache;

/**
 * An article, category or author was saved or deleted: rebuild the site's
 * sitemaps and RSS feeds on their next request.
 */
class FlushFeeds
{
    public function handle(): void
    {
        FeedCache::flush();
    }
}
