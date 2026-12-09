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
            $this->stat(__('analytics.all_sites_stats_widget.page_views_all_sites'), Format::count($now['page_views']), $now['page_views'], $before['page_views'] ?? null, chart: array_values($daily)),
            $this->stat(__('analytics.all_sites_stats_widget.unique_visitors'), Format::count($now['visitors']), $now['visitors'], $before['visitors'] ?? null),
            $this->stat(__('analytics.all_sites_stats_widget.visits'), Format::count($now['visits']), $now['visits'], $before['visits'] ?? null),
            $this->stat(__('analytics.all_sites_stats_widget.bounce_rate'), $now['bounce_rate'].'%', $now['bounce_rate'], $before['bounce_rate'] ?? null, lowerIsBetter: true),
            $this->stat(__('analytics.all_sites_stats_widget.articles_published'), Format::count($now['articles_published']), $now['articles_published'], $before['articles_published'] ?? null),
            Stat::make(__('analytics.all_sites_stats_widget.sites'), __('analytics.all_sites_stats_widget.active', ['count' => $active]))->description(trans_choice('analytics.all_sites_stats_widget.total', $sites->count(), ['count' => $sites->count()]))->color('gray'),
        ];
    }
}
