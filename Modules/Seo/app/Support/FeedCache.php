<?php

declare(strict_types=1);

namespace Modules\Seo\Support;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Cache for the site's sitemaps and RSS feeds. The cache key prefix is per site
 * (CachePrefixBootstrapper), so each site has its own copy.
 *
 * Every key carries a version: flush() changes the version, so all feeds are rebuilt
 * on the next request after an article or category changes. Old copies simply expire.
 */
class FeedCache
{
    /** Seconds a feed is kept; also covers scheduled articles going live without a save. */
    public const TTL = 900;

    protected const VERSION_KEY = 'seo_feeds_version';

    public static function remember(string $name, Closure $build): mixed
    {
        return Cache::remember('seo_feeds.'.self::version().'.'.$name, self::TTL, $build);
    }

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, Str::random(8));
    }

    protected static function version(): string
    {
        return (string) Cache::rememberForever(self::VERSION_KEY, fn (): string => Str::random(8));
    }
}
