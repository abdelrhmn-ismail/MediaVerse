<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Pages;

use Filament\Support\Icons\Heroicon;
use Modules\Analytics\Filament\Widgets\ReportTableWidget;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;

/** Step 4: what visitors do: entry and exit pages, scroll depth, next page, internal searches. */
class Behaviour extends AnalyticsPage
{
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'analytics.behaviour';

    protected static ?string $slug = 'analytics/behaviour';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCursorArrowRays;

    protected static ?int $navigationSort = 4;

    protected function exportReports(): array
    {
        return ['entry_pages', 'exit_pages', 'scroll_depth', 'next_pages', 'search_terms', 'searches_no_results'];
    }

    public function getWidgets(): array
    {
        return [
            ReportTableWidget::make(['report' => 'entry_pages', 'limit' => 15]),
            ReportTableWidget::make(['report' => 'exit_pages', 'limit' => 15]),
            ReportTableWidget::make(['report' => 'scroll_depth', 'limit' => 15, 'description' => __('analytics.behaviour.share_views_reached_each_part_article')]),
            ReportTableWidget::make(['report' => 'next_pages', 'limit' => 15, 'description' => __('analytics.behaviour.page_opened_next_same_visit')]),
            ReportTableWidget::make(['report' => 'search_terms', 'limit' => 15]),
            ReportTableWidget::make(['report' => 'searches_no_results', 'limit' => 15, 'description' => __('analytics.behaviour.what_readers_looked_did_not_find')]),
        ];
    }
}
