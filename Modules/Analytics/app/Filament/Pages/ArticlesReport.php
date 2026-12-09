<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Pages;

use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Modules\Analytics\Filament\Widgets\ArticleTrendChart;
use Modules\Analytics\Filament\Widgets\ReportTableWidget;
use Modules\Analytics\Services\SiteReportService;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * Step 8: every article with views, visitors, engaged time and scroll depth; top and rising
 * articles; one article over time with its sources and countries (picked in the filter).
 */
class ArticlesReport extends AnalyticsPage
{
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'analytics.articles_report';

    protected static ?string $slug = 'analytics/articles';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?int $navigationSort = 8;

    protected function exportReports(): array
    {
        return ['articles', 'rising_articles', 'scroll_depth', 'article_categories', 'article_authors', 'article_sources', 'article_countries'];
    }

    protected function filterComponents(): array
    {
        return [
            ...parent::filterComponents(),
            Select::make('article')
                ->label(__('analytics.articles_report.article_detail_below'))
                ->options(fn (): array => app(SiteReportService::class)->articleOptions($this->range()))
                ->placeholder(__('analytics.articles_report.most_read_article'))
                ->searchable(),
        ];
    }

    /** The article export reports follow the article picked in the filter. */
    protected function export(string $report): StreamedResponse
    {
        $article = $this->filters['article'] ?? null;
        $article = is_scalar($article) && ctype_digit((string) $article)
            ? (string) $article
            : array_key_first(app(SiteReportService::class)->articleOptions($this->range()));

        return app(SiteReportService::class)->csv($report, $this->range(), in_array($report, ['article_sources', 'article_countries'], true) && $article !== null ? (string) $article : null);
    }

    public function getWidgets(): array
    {
        return [
            ReportTableWidget::make(['report' => 'articles', 'limit' => 100, 'heading' => __('analytics.articles_report.all_articles_read_period'), 'fullWidth' => true]),
            ReportTableWidget::make(['report' => 'rising_articles', 'limit' => 10, 'description' => __('analytics.articles_report.most_views_gained_against_previous_period')]),
            ReportTableWidget::make(['report' => 'article_categories', 'limit' => 10, 'heading' => __('analytics.articles_report.categories')]),
            ArticleTrendChart::class,
            ReportTableWidget::make(['report' => 'article_sources', 'forSelectedArticle' => true, 'heading' => __('analytics.articles_report.where_readers_came')]),
            ReportTableWidget::make(['report' => 'article_countries', 'forSelectedArticle' => true, 'heading' => __('analytics.articles_report.readers_countries')]),
        ];
    }
}
