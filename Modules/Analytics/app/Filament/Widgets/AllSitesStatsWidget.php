<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Modules\Analytics\Filament\Widgets\Concerns\BuildsStats;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\AnalyticsReportService;
use Modules\Analytics\Support\Format;
use Modules\Sites\Services\SiteContext;

/** All sites: platform totals for the period. */
class AllSitesStatsWidget extends StatsOverviewWidget
{
    use BuildsStats;
    use ReadsPeriod;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $range = $this->range();
        $report = app(AnalyticsReportService::class)->allSitesOverview($range);
        [$now, $before] = [$report['current'], $range->compare ? $report['previous'] : []];
        $daily = $report['series']->reduce(function (array $sum, $days) {
            foreach ($days->values() as $i => $day) {
                $sum[$i] = ($sum[$i] ?? 0) + $day['page_views'];
            }

            return $sum;
        }, []);

        $sites = app(SiteContext::class)->switchableSites();
        $active = $sites->filter(fn ($site) => $site->isActive())->count();

        return [
            $this->stat('Page views, all sites', Format::count($now['page_views']), $now['page_views'], $before['page_views'] ?? null, chart: array_values($daily)),
            $this->stat('Unique visitors', Format::count($now['visitors']), $now['visitors'], $before['visitors'] ?? null),
            $this->stat('Visits', Format::count($now['visits']), $now['visits'], $before['visits'] ?? null),
            $this->stat('Bounce rate', $now['bounce_rate'].'%', $now['bounce_rate'], $before['bounce_rate'] ?? null, lowerIsBetter: true),
            $this->stat('Articles published', Format::count($now['articles_published']), $now['articles_published'], $before['articles_published'] ?? null),
            Stat::make('Sites', "{$active} active")->description($sites->count().' sites in total')->color('gray'),
        ];
    }
}
