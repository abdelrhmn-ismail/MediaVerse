<?php

declare(strict_types=1);

namespace Modules\Sites\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Modules\Analytics\Services\TrackingContext;
use Modules\Sites\Services\PageCacheService;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-page cache of the public sites (PageCacheService). The innermost middleware of the "site"
 * group (added after every module has booted), so redirects, the maintenance page, analytics and
 * cookies still run around it on every hit. Answers carry "X-Page-Cache: hit" or "miss".
 */
class ServeCachedPage
{
    public function __construct(
        protected PageCacheService $cache,
        protected TrackingContext $tracking,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->cache->accepts($request)) {
            return $next($request);
        }

        $pageViewId = View::shared('pageViewId');
        $pageViewId = is_string($pageViewId) ? $pageViewId : null;

        if (($page = $this->cache->fetch($request, $pageViewId)) !== null) {
            $this->tracking->restore($page['tracking']);

            return $this->cache->respond($page);
        }

        $response = $next($request);

        if ($this->cache->storable($response) && ! $this->tracking->shouldSkip()) {
            $this->cache->store($request, $response, $pageViewId, $this->tracking->toArray());
            $response->headers->set(PageCacheService::HEADER, 'miss');
        }

        return $response;
    }
}
