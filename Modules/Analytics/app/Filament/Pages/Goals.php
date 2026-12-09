<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Pages;

use Filament\Support\Icons\Heroicon;
use Modules\Analytics\Filament\Widgets\GoalStatsWidget;
use Modules\Analytics\Filament\Widgets\ReportTableWidget;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * Step 9: newsletter sign-ups, comments, outbound clicks and share-button clicks,
 * with the conversion rate per source and per article.
 */
class Goals extends AnalyticsPage
{
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'analytics.goals';

    protected static ?string $slug = 'analytics/goals';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?int $navigationSort = 9;

    protected function exportReports(): array
    {
        return ['goals', 'goals_by_source', 'goals_by_article'];
    }

    public function getWidgets(): array
    {
        return [
            GoalStatsWidget::class,
            ReportTableWidget::make(['report' => 'goals_by_source', 'fullWidth' => true, 'description' => 'Which sources bring readers who sign up, comment, share or click out.']),
            ReportTableWidget::make(['report' => 'goals_by_article', 'limit' => 20, 'fullWidth' => true, 'description' => 'Articles where goals were reached, with goals per 100 views.']),
        ];
    }
}
