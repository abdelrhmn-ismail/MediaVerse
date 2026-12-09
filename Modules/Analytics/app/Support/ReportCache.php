<?php

declare(strict_types=1);

namespace Modules\Analytics\Support;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Cache for analytics report results. Use it with tenancy initialized: the cache key prefix
 * is per site (CachePrefixBootstrapper). Every roll-up calls flush(), which changes the
 * version in the keys, so reports never show numbers older than the last roll-up.
 *
 * Only plain arrays and scalars may be cached (the cache does not unserialize objects).
 * Keys include the admin language, because some names in reports are translated.
 */
final class ReportCache
{
    protected const VERSION_KEY = 'analytics_report_version';

    public static function remember(string $name, Closure $build): mixed
    {
        $ttl = (int) config('analytics.report_cache_seconds', 600);

        if ($ttl <= 0) {
            return $build();
        }

        return Cache::remember('analytics.'.self::version().'.'.app()->getLocale().'.'.md5($name), $ttl, $build);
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
