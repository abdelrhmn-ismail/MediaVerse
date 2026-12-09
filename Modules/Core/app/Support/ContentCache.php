<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Cache for what the public site shows: home page sections, the category menu,
 * most read, sitemaps, RSS feeds and whole pages for visitors (Sites' page cache). Use it only with tenancy initialized: the cache
 * key prefix is per site (CachePrefixBootstrapper), so each site has its own copy.
 *
 * Every key carries a version. flush() changes the version, so everything is rebuilt
 * on the next request after content changes (see FlushContentCache); old copies
 * simply expire. The TTL also covers scheduled articles going live without a save.
 */
class ContentCache
{
    /** Default seconds an entry is kept. */
    public const TTL = 300;

    protected const VERSION_KEY = 'content_cache_version';

    public static function remember(string $name, Closure $build, int $ttl = self::TTL): mixed
    {
        return Cache::remember('content.'.self::version().'.'.$name, $ttl, $build);
    }

    /** A stored entry, or null (used by the page cache, which stores only some responses). */
    public static function get(string $name): mixed
    {
        return Cache::get('content.'.self::version().'.'.$name);
    }

    public static function put(string $name, mixed $value, int $ttl = self::TTL): void
    {
        Cache::put('content.'.self::version().'.'.$name, $value, $ttl);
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
