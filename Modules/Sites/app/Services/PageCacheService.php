<?php

declare(strict_types=1);

namespace Modules\Sites\Services;

use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Support\ContentCache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Whole public pages kept for a few minutes for visitors, per site (Settings › General › Speed).
 * Served by the ServeCachedPage middleware, the innermost one of the "site" group.
 *
 * - Only GET pages without a query string (except ?page=N), for visitors with no message waiting in
 *   their session (form errors, "subscribed") and not signed in.
 * - Only 200 HTML answers that set no cookie of their own: never 404s, redirects, errors or previews.
 * - Stored in ContentCache, so every content change (articles, categories, pages, settings, prices, ...)
 *   clears the cached pages of the site at once; the time limit covers scheduled articles going live.
 * - The parts that belong to one visitor are put back on every hit: the form token (CSRF) and the
 *   analytics page view id. What the page told analytics (article, title, search) is kept with it,
 *   so views served from the cache are counted for the right article.
 */
class PageCacheService
{
    public const HEADER = 'X-Page-Cache';

    protected const CSRF_MARK = '@@mv-csrf@@';

    protected const VIEW_MARK = '@@mv-page-view@@';

    public function __construct(protected SiteSettingsService $settings)
    {
    }

    /** Whether the site keeps pages (platform switch and the site's own setting). */
    public function isOn(): bool
    {
        return tenancy()->initialized
            && (bool) config('sites.page_cache.enabled', true)
            && (bool) $this->settings->get('performance.page_cache', true);
    }

    /** Seconds a page is kept (1–60 minutes). */
    public function ttl(): int
    {
        return max(1, min(60, (int) $this->settings->get('performance.page_cache_minutes', 5))) * 60;
    }

    /** Whether this request may be answered from (and stored in) the cache. */
    public function accepts(Request $request): bool
    {
        if (! $request->isMethod('GET') || $request->ajax() || ! $this->isOn()) {
            return false;
        }

        $allowed = (array) config('sites.page_cache.allowed_query', ['page']);

        foreach ($this->query($request) as $name => $value) {
            if (! in_array($name, $allowed, true) || ! is_string($value) || ! ctype_digit($value)) {
                return false;
            }
        }

        if (Auth::check()) {
            return false;
        }

        // A message waits for this visitor (form errors, old input, "subscribed"): the page is theirs only.
        return ! $request->hasSession() || $request->session()->get('_flash.old', []) === [];
    }

    /**
     * The cached copy of the page, ready to send, or null.
     */
    public function fetch(Request $request, ?string $pageViewId): ?array
    {
        $entry = ContentCache::get($this->key($request));

        if (! is_array($entry) || ! isset($entry['content'])) {
            return null;
        }

        $content = str_replace(self::CSRF_MARK, $request->hasSession() ? (string) $request->session()->token() : '', (string) $entry['content']);
        $content = $pageViewId !== null
            ? str_replace(self::VIEW_MARK, $pageViewId, $content)
            : (string) preg_replace('~\s*<meta name="mv-page-view" content="'.preg_quote(self::VIEW_MARK, '~').'">~', '', $content);

        return ['content' => $content, 'type' => (string) $entry['type'], 'tracking' => (array) ($entry['tracking'] ?? [])];
    }

    /** A response for a cached copy (fetch()). */
    public function respond(array $page): Response
    {
        return new HttpResponse($page['content'], 200, ['Content-Type' => $page['type'], self::HEADER => 'hit']);
    }

    /** Whether a response may be kept: a normal HTML page that set no cookie of its own. */
    public function storable(Response $response): bool
    {
        return $response->getStatusCode() === 200
            && $response instanceof HttpResponse
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && $response->headers->getCookies() === [];
    }

    /**
     * Keeps a page, without the visitor's own parts (form token, page view id).
     * While the site records analytics, only pages built with a page view id are kept (a visitor who
     * sent "Do Not Track" gets a page without one, which would lose other visitors' engaged time).
     *
     * @param  array<string, mixed>  $tracking  what the page told analytics (TrackingContext::toArray())
     */
    public function store(Request $request, Response $response, ?string $pageViewId, array $tracking): void
    {
        $content = (string) $response->getContent();

        if ($request->hasSession() && ($token = (string) $request->session()->token()) !== '') {
            $content = str_replace($token, self::CSRF_MARK, $content);
        }

        if ($pageViewId !== null) {
            $content = str_replace($pageViewId, self::VIEW_MARK, $content);
        } elseif ($this->settings->get('privacy.analytics_enabled', true)) {
            return;
        }

        ContentCache::put($this->key($request), [
            'content' => $content,
            'type' => (string) $response->headers->get('Content-Type'),
            'tracking' => $tracking,
        ], $this->ttl());
    }

    protected function key(Request $request): string
    {
        $query = $this->query($request);
        ksort($query);

        return 'page.'.sha1($request->getHost().'|'.$request->getPathInfo().'|'.http_build_query($query));
    }

    /** @return array<string, mixed> the query string without campaign tags (sites.page_cache.ignored_query) */
    protected function query(Request $request): array
    {
        return array_diff_key($request->query(), array_flip((array) config('sites.page_cache.ignored_query', [])));
    }
}
