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
            Stat::make(__('articles.article_stats_widget.total_views'), Format::count((int) $this->record->views_count))
                ->description($this->record->published_at ? __('articles.article_stats_widget.since', ['date' => $this->record->published_at->translatedFormat('j M Y')]) : __('articles.article_stats_widget.not_published')),
            Stat::make(__('articles.article_stats_widget.views_30'), Format::count($last30['page_views']))
                ->chart($daily)
                ->color('primary')
                ->description(__('articles.article_stats_widget.daily_views')),
            Stat::make(__('articles.article_stats_widget.visitors_30'), Format::count($last30['visitors'])),
            Stat::make(__('articles.article_stats_widget.engaged'), Format::duration($last30['avg_engaged_seconds']))
                ->description(__('articles.article_stats_widget.per_view_last_30_days')),
        ];
    }
}
