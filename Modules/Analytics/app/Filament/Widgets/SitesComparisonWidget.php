<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\Widget;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\AnalyticsReportService;
use Modules\Sites\Services\SiteContext;

/**
 * All sites side by side: the main numbers of every site for the range, each with its
 * change against the previous period. Reads the central daily totals (site_daily_stats).
 */
class SitesComparisonWidget extends Widget
{
    use ReadsPeriod;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 3;

    protected string $view = 'analytics::filament.widgets.sites-comparison';

    protected int|string|array $columnSpan = 'full';

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $rows = app(AnalyticsReportService::class)->sitesTable($this->range());
        $max = max(1, (int) collect($rows)->max('page_views'));

        return [
            'compare' => $this->range()->compare,
            'rows' => array_map(fn (array $row) => $row + [
                'switchUrl' => SiteContext::dashboardUrl($row['id']),
                'share' => round($row['page_views'] / $max * 100),
            ], $rows),
        ];
    }
}
