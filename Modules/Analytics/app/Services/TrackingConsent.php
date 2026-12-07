<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use Illuminate\Http\Request;
use Modules\Sites\Services\SiteSettingsService;

/**
 * Whether the current site may record this visitor: analytics switched on in the site's
 * privacy settings, and no "Do Not Track" / Global Privacy Control signal when the site
 * respects it. Used for page views, beacons and goals alike.
 */
class TrackingConsent
{
    public function __construct(protected SiteSettingsService $settings)
    {
    }

    public function allows(Request $request): bool
    {
        if (! tenancy()->initialized || ! $this->settings->get('privacy.analytics_enabled', true)) {
            return false;
        }

        $optedOut = $request->headers->get('dnt') === '1' || $request->headers->get('sec-gpc') === '1';

        return ! ($optedOut && $this->settings->get('privacy.respect_dnt', true));
    }
}
