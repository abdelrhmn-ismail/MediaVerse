<?php

declare(strict_types=1);

namespace Modules\Analytics\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Modules\Analytics\Data\PageViewData;
use Modules\Analytics\Jobs\RecordPageView;
use Modules\Analytics\Services\TrackingContext;
use Modules\Sites\Services\SiteSettingsService;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records a page view for every HTML page a public site returns.
 *
 * The page view id is shared with the views as $pageViewId, so the theme's
 * beacon script can send the engaged time and scroll depth for it later.
 * Recording happens after the response is sent (or on the queue), so it never
 * slows the page down.
 */
class TrackPageView
{
    public function __construct(
        protected TrackingContext $context,
        protected SiteSettingsService $settings,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->mayTrack($request)) {
            View::share('pageViewId', null);

            return $next($request);
        }

        $uuid = (string) Str::uuid7();
        View::share('pageViewId', $uuid);

        $response = $next($request);

        if (! $this->isTrackable($request, $response)) {
            return $response;
        }

        $cookieName = (string) config('analytics.visitor_cookie');
        $visitorId = $request->cookie($cookieName);

        if (! is_string($visitorId) || ! Str::isUuid($visitorId)) {
            $visitorId = (string) Str::uuid();
        }

        // Refreshed on every page so it lives "visitor_cookie_days" after the last visit.
        $response->headers->setCookie(Cookie::make(
            $cookieName,
            $visitorId,
            (int) config('analytics.visitor_cookie_days') * 24 * 60,
            httpOnly: true,
            sameSite: 'lax',
        ));

        $data = PageViewData::fromRequest($request, $uuid, $visitorId, [$request->getHost()], $this->context->toArray());

        match (config('analytics.dispatch')) {
            'queue' => RecordPageView::dispatch($data),
            'sync' => RecordPageView::dispatchSync($data),
            default => RecordPageView::dispatchAfterResponse($data),
        };

        return $response;
    }

    protected function mayTrack(Request $request): bool
    {
        if (! $request->isMethod('GET') || $request->ajax() || ! tenancy()->initialized) {
            return false;
        }

        // Browser prefetch / prerender is not a real visit.
        $purpose = strtolower((string) ($request->headers->get('sec-purpose') ?? $request->headers->get('purpose')));

        if (str_contains($purpose, 'prefetch')) {
            return false;
        }

        if (! $this->settings->get('privacy.analytics_enabled', true)) {
            return false;
        }

        $optedOut = $request->headers->get('dnt') === '1' || $request->headers->get('sec-gpc') === '1';

        return ! ($optedOut && $this->settings->get('privacy.respect_dnt', true));
    }

    protected function isTrackable(Request $request, Response $response): bool
    {
        if ($this->context->shouldSkip() || $response->getStatusCode() !== 200) {
            return false;
        }

        return str_contains((string) $response->headers->get('content-type'), 'text/html');
    }
}
