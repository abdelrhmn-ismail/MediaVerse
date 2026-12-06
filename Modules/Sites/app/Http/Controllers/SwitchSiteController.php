<?php

declare(strict_types=1);

namespace Modules\Sites\Http\Controllers;

use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Sites\Services\SiteContext;

/**
 * Selects a site (or "All sites") in the admin panel and goes back to the dashboard,
 * or to ?redirect=/admin/... (a path inside the panel only, never another host).
 */
class SwitchSiteController
{
    public function __invoke(Request $request, SiteContext $context, ?string $site = null): RedirectResponse
    {
        $site = $site === 'all' ? null : $site;
        $panel = Filament::getCurrentOrDefaultPanel();

        if (! $context->select($site)) {
            Notification::make()->title('That site no longer exists.')->danger()->send();

            return redirect()->to($panel->getUrl());
        }

        return redirect()->to($this->safeRedirect($request->query('redirect'), $panel->getPath()) ?? $panel->getUrl());
    }

    protected function safeRedirect(mixed $redirect, string $panelPath): ?string
    {
        if (! is_string($redirect) || $redirect === '' || ! str_starts_with($redirect, '/') || str_starts_with($redirect, '//') || str_contains($redirect, '\\')) {
            return null;
        }

        $prefix = '/'.trim($panelPath, '/');

        return ($redirect === $prefix || Str::startsWith($redirect, $prefix.'/')) && parse_url($redirect, PHP_URL_HOST) === null ? $redirect : null;
    }
}
