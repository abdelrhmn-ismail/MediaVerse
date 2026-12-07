<?php

declare(strict_types=1);

namespace Modules\Seo\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Seo\Services\NotFoundService;
use Modules\Seo\Services\RedirectService;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pushed into the public "site" middleware group. Only acts when a page answers 404,
 * so normal pages cost nothing:
 * - a redirect for the path → 301/302 to its target (query string kept), or 410 Gone;
 * - otherwise the path is counted in the 404 monitor.
 *
 * Paths that match no route at all reach it too, through the catch-all route in
 * Modules/Seo/routes/tenant.php.
 */
class HandleMissingPages
{
    public function __construct(
        protected RedirectService $redirects,
        protected NotFoundService $notFound,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // A draft site answers 404 for everything (EnsureSiteIsAvailable): nothing to redirect or log.
        if ($response->getStatusCode() !== 404 || ! $request->isMethodCacheable() || ! tenant()?->isActive()) {
            return $response;
        }

        $path = $request->getPathInfo();
        $redirect = $this->redirects->forPath($path);

        if ($redirect === null) {
            $this->notFound->record($path, $request->headers->get('referer'));

            return $response;
        }

        $this->redirects->recordHit($redirect);

        if ($redirect->isGone()) {
            abort(410);
        }

        return redirect()->to($this->redirects->targetUrl($redirect, $request->getQueryString()), $redirect->status_code->value);
    }
}
