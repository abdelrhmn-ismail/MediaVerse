<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Pages;

use Filament\Support\Icons\Heroicon;
use Modules\Analytics\Filament\Widgets\TopListWidget;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;

/** What visitors read. */
class Content extends AnalyticsPage
{
    use RequiresSelectedSite;

    protected static ?string $slug = 'analytics/content';

    protected static ?string $title = 'Content performance';

    protected static ?string $navigationLabel = 'Content';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?int $navigationSort = 4;

    public function getWidgets(): array
    {
        return [
            TopListWidget::make(['heading' => 'Top articles', 'dimension' => 'article', 'metric' => 'page_views', 'limit' => 15]),
            TopListWidget::make(['heading' => 'Top pages', 'dimension' => 'page', 'metric' => 'page_views', 'limit' => 15]),
            TopListWidget::make(['heading' => 'Categories', 'dimension' => 'category', 'metric' => 'page_views']),
            TopListWidget::make(['heading' => 'Authors', 'dimension' => 'author', 'metric' => 'page_views']),
            TopListWidget::make(['heading' => 'Landing pages', 'dimension' => 'landing_page']),
            TopListWidget::make(['heading' => 'Exit pages', 'dimension' => 'exit_page']),
        ];
    }
}
