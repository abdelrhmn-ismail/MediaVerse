<?php

declare(strict_types=1);

namespace Modules\Sites\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Sites\Services\SiteContext;
use Symfony\Component\HttpFoundation\Response;

/**
 * Starts the tenancy of the site selected in the admin panel.
 * Registered as persistent panel middleware, so Livewire requests get it too.
 */
class InitializeSelectedSite
{
    public function __construct(protected SiteContext $context)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $this->context->initialize();

        return $next($request);
    }
}
