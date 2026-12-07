<?php

declare(strict_types=1);

namespace Modules\Sites\View;

use Illuminate\View\View;
use Modules\Core\Themes\ThemeManager;
use Modules\Sites\Services\SiteSettingsService;

/**
 * Gives every theme view $site, $settings, $copyright and $media (resources/themes/README.md).
 * Scoped: settings are read once per request and site.
 */
class SiteComposer
{
    /** @var array<string, array> */
    protected array $settings = [];

    /** @var array<string, string> */
    protected array $copyright = [];

    public function __construct(protected SiteSettingsService $siteSettings)
    {
    }

    public function compose(View $view): void
    {
        if (! tenancy()->initialized) {
            return;
        }

        $siteId = (string) tenant('id');

        $view->with([
            'site' => tenant(),
            'settings' => $this->settings[$siteId] ??= $this->siteSettings->all(),
            'copyright' => $this->copyright[$siteId] ??= $this->siteSettings->copyright((string) (tenant('name') ?: config('app.name'))),
            'media' => ThemeManager::mediaUrl(...),
        ]);
    }
}
