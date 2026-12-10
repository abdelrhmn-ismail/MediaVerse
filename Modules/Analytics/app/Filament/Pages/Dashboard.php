<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Pages;

use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Modules\Analytics\Filament\Widgets\AllSitesStatsWidget;
use Modules\Analytics\Filament\Widgets\AllSitesTrafficChart;
use Modules\Analytics\Filament\Widgets\DevicesChart;
use Modules\Analytics\Filament\Widgets\RealtimeWidget;
use Modules\Analytics\Filament\Widgets\SitesAttentionWidget;
use Modules\Analytics\Filament\Widgets\SitesComparisonWidget;
use Modules\Analytics\Filament\Widgets\SiteStatsWidget;
use Modules\Analytics\Filament\Widgets\SiteTrafficChart;
use Modules\Analytics\Filament\Widgets\SourcesChart;
use Modules\Analytics\Filament\Widgets\TopListWidget;
use Modules\Analytics\Services\AnalyticsReportService;
use Modules\Articles\Filament\Widgets\ContentQueueWidget;
use Modules\Newsroom\Filament\Widgets\AlertsWidget;
use Modules\Newsroom\Filament\Widgets\BriefWidget;
use Modules\Newsroom\Filament\Widgets\SitesBriefWidget;
use Modules\Seo\Filament\Widgets\SeoHealthStats;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * Admin home. "All sites": platform totals and sites compared.
 * One site selected: that site's overview.
 */
class Dashboard extends AnalyticsPage
{
    use TranslatedPage;

    protected static string $lang = 'analytics.dashboard';

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?int $navigationSort = -2;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    public static function getRoutePath(Panel $panel): string
    {
        return '/';
    }

    protected function exportReports(): array
    {
        return tenancy()->initialized ? ['daily', 'pages', 'referrers'] : ['sites'];
    }

    protected function export(string $report): StreamedResponse
    {
        return tenancy()->initialized ? parent::export($report) : app(AnalyticsReportService::class)->sitesCsv($this->range());
    }

    public function getTitle(): string|Htmlable
    {
        return tenancy()->initialized ? __('analytics.dashboard.site_overview', ['site' => tenant('name')]) : __('analytics.dashboard.all_sites');
    }

    public function getWidgets(): array
    {
        if (! tenancy()->initialized) {
            return [SitesBriefWidget::class, AllSitesStatsWidget::class, SitesAttentionWidget::class, AllSitesTrafficChart::class, SitesComparisonWidget::class];
        }

        return [
            BriefWidget::class,
            AlertsWidget::class,
            SiteStatsWidget::class,
            RealtimeWidget::class,
            ContentQueueWidget::class,
            SiteTrafficChart::class,
            SourcesChart::class,
            DevicesChart::class,
            TopListWidget::make(['heading' => __('analytics.dashboard.top_pages'), 'dimension' => 'page', 'metric' => 'page_views']),
            TopListWidget::make(['heading' => __('analytics.dashboard.top_referrers'), 'dimension' => 'referrer_host']),
            SeoHealthStats::class,
        ];
    }
}
