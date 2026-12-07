<?php

declare(strict_types=1);

namespace Modules\Sites\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Site dashboard (admin/site/{site}/...): start that site's tenancy, so every screen reads and
 * writes the site's own database. Runs on Livewire requests too (persistent middleware).
 */
class InitializeSiteFromPanel
{
    public function handle(Request $request, Closure $next): Response
    {
        $site = Filament::getTenant();

        if ($site instanceof Tenant && tenant('id') !== $site->getTenantKey()) {
            tenancy()->initialize($site);
        }

        return $next($request);
    }
}
