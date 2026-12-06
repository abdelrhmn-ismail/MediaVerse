<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Facades\Filament;
use Filament\Widgets\Widget;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\AnalyticsReportService;
use Modules\Analytics\Support\Format;
use Modules\Sites\Services\SiteContext;

/** All sites: one row per site with its numbers and change vs the previous period. */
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
        $comparison = app(AnalyticsReportService::class)->sitesComparison($this->period());
        $empty = ['page_views' => 0, 'visitors' => 0, 'visits' => 0, 'bounce_rate' => 0, 'avg_engaged_seconds' => 0, 'articles_published' => 0];

        $rows = app(SiteContext::class)->switchableSites()->map(function ($site) use ($comparison, $empty) {
            $now = $comparison[$site->id]['current'] ?? $empty;
            $before = $comparison[$site->id]['previous'] ?? $empty;

            return [
                'id' => $site->id,
                'name' => $site->name,
                'status' => $site->status->getLabel(),
                'statusColor' => $site->status->getColor(),
                'url' => $site->url(),
                'switchUrl' => Filament::getCurrentOrDefaultPanel()->route('switch-site', ['site' => $site->id]),
                'page_views' => $now['page_views'],
                'views' => Format::count($now['page_views']),
                'change' => Format::change($now['page_views'], $before['page_views']),
                'visitors' => Format::count($now['visitors']),
                'bounce' => $now['bounce_rate'].'%',
                'engaged' => Format::duration((int) $now['avg_engaged_seconds']),
                'articles' => $now['articles_published'],
            ];
        })->sortByDesc('page_views')->values();

        $max = max(1, (int) $rows->max('page_views'));

        return ['rows' => $rows->map(fn (array $row) => $row + ['share' => round($row['page_views'] / $max * 100)])->all()];
    }
}
