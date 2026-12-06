<?php

declare(strict_types=1);

namespace Modules\Sites\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Core\Enums\SiteStatus;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public site requests: a draft site does not exist for visitors (404),
 * a site in maintenance shows its theme's maintenance page (503).
 */
class EnsureSiteIsAvailable
{
    public function handle(Request $request, Closure $next): Response
    {
        $status = tenant()?->getAttribute('status');

        if ($status === SiteStatus::Draft) {
            abort(404);
        }

        if ($status === SiteStatus::Maintenance) {
            return response()->view('theme::errors.503', [], 503)->header('Retry-After', '3600');
        }

        return $next($request);
    }
}
