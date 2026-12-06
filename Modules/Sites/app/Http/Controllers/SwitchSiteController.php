<?php

declare(strict_types=1);

namespace Modules\Sites\Http\Controllers;

use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Modules\Sites\Services\SiteContext;

/**
 * Selects a site (or "All sites") in the admin panel and goes back to the dashboard.
 */
class SwitchSiteController
{
    public function __invoke(SiteContext $context, ?string $site = null): RedirectResponse
    {
        $site = $site === 'all' ? null : $site;

        if (! $context->select($site)) {
            Notification::make()->title('That site no longer exists.')->danger()->send();
        }

        return redirect()->to(Filament::getCurrentOrDefaultPanel()->getUrl());
    }
}
