<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Pages;

use Filament\Support\Icons\Heroicon;
use Modules\Analytics\Filament\Widgets\ReportTableWidget;
use Modules\Analytics\Filament\Widgets\ScrollDepthChart;
use Modules\Analytics\Filament\Widgets\TimeBucketsChart;
use Modules\Analytics\Filament\Widgets\TimeStatsWidget;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;

/** Step 3: how long visitors stay: per visit, per page, per category and per author, and time buckets. */
class Engagement extends AnalyticsPage
{
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'analytics.engagement';

    protected static ?string $slug = 'analytics/time-on-site';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 3;

    protected function exportReports(): array
    {
        return ['time_buckets', 'pages', 'article_categories', 'article_authors'];
    }

    public function getWidgets(): array
    {
        return [
            TimeStatsWidget::class,
            TimeBucketsChart::class,
            ScrollDepthChart::class,
            ReportTableWidget::make(['report' => 'time_buckets', 'heading' => __('analytics.engagement.engaged_time_buckets')]),
            ReportTableWidget::make(['report' => 'article_categories', 'limit' => 15]),
            ReportTableWidget::make(['report' => 'pages', 'limit' => 15, 'heading' => __('analytics.engagement.time_per_page')]),
            ReportTableWidget::make(['report' => 'article_authors', 'limit' => 15]),
        ];
    }
}
