<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\Widget;
use Modules\Analytics\Services\SiteAttentionService;
use Modules\Sites\Services\SiteContext;

/** All sites: what needs attention on each site, with a link that opens the site. */
class SitesAttentionWidget extends Widget
{
    protected static bool $isDiscovered = false;

    protected static ?int $sort = 2;

    protected string $view = 'analytics::filament.widgets.sites-attention';

    protected int|string|array $columnSpan = 'full';

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return [
            'sites' => array_map(
                fn (array $site) => $site + ['switchUrl' => SiteContext::dashboardUrl($site['id'])],
                app(SiteAttentionService::class)->report(),
            ),
        ];
    }
}
