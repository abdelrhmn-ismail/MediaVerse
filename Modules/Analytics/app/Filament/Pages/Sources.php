<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Pages;

use Filament\Support\Icons\Heroicon;
use Modules\Analytics\Filament\Widgets\ReportTableWidget;
use Modules\Analytics\Filament\Widgets\SourcesChart;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;

/** Step 5: where visitors come from: websites, search, social, AI assistants, campaigns, Google News / Discover. */
class Sources extends AnalyticsPage
{
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'analytics.sources';

    protected static ?string $slug = 'analytics/sources';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingUp;

    protected static ?int $navigationSort = 5;

    protected function exportReports(): array
    {
        return ['source_types', 'referrers', 'search_engines', 'social_networks', 'ai_assistants', 'news', 'campaigns', 'utm_sources', 'utm_mediums'];
    }

    public function getWidgets(): array
    {
        return [
            SourcesChart::class,
            ReportTableWidget::make(['report' => 'source_types']),
            ReportTableWidget::make(['report' => 'referrers', 'limit' => 15]),
            ReportTableWidget::make(['report' => 'search_engines']),
            ReportTableWidget::make(['report' => 'social_networks']),
            ReportTableWidget::make(['report' => 'ai_assistants', 'description' => __('analytics.sources.chatgpt_perplexity_gemini_copilot_claude')]),
            ReportTableWidget::make(['report' => 'news', 'description' => __('analytics.sources.news_google_com_discover_feed_google')]),
            ReportTableWidget::make(['report' => 'campaigns', 'limit' => 15, 'description' => __('analytics.sources.links_tagged_utm_source_utm_medium')]),
        ];
    }
}
