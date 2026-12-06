<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;
use Modules\Analytics\Services\AnalyticsReportService;
use Modules\Analytics\Support\Format;
use Modules\Articles\Models\Article;

/**
 * Edit article page: how the article is doing (all-time views, last 30 days from analytics).
 */
class ArticleStatsWidget extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    /** Set by EditArticle (Filament passes the page record to header widgets). */
    public ?Model $record = null;

    protected ?string $pollingInterval = null;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        if (! $this->record instanceof Article) {
            return [];
        }

        $last30 = app(AnalyticsReportService::class)->itemOverview('article', (string) $this->record->getKey(), 30);
        $daily = $last30['series']->pluck('page_views')->values()->all();

        return [
            Stat::make('Total views', Format::count((int) $this->record->views_count))
                ->description($this->record->published_at ? 'since '.$this->record->published_at->format('M j, Y') : 'not published yet'),
            Stat::make('Views, last 30 days', Format::count($last30['page_views']))
                ->chart($daily)
                ->color('primary')
                ->description('daily views'),
            Stat::make('Visitors, last 30 days', Format::count($last30['visitors'])),
            Stat::make('Avg. engaged time', Format::duration($last30['avg_engaged_seconds']))
                ->description('per view, last 30 days'),
        ];
    }
}
