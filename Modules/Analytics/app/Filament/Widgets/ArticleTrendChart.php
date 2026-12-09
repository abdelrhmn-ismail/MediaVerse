<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\SiteReportService;
use Modules\Analytics\Support\Format;

/** Article report: the article picked in the filter, day by day, with its totals and change. */
class ArticleTrendChart extends ChartWidget
{
    use ReadsPeriod;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'line';
    }

    public function getHeading(): string|Htmlable|null
    {
        $article = $this->selectedArticle();

        return $article === null ? __('analytics.article_trend.heading') : (app(SiteReportService::class)->articleOptions($this->range())[$article] ?? __('analytics.article_trend.article_number', ['id' => $article]));
    }

    public function getDescription(): string|Htmlable|null
    {
        $article = $this->selectedArticle();

        if ($article === null) {
            return __('analytics.article_trend.none');
        }

        $report = app(SiteReportService::class)->article($article, $this->range());
        $now = $report['totals'];
        $change = $report['previous'] !== null ? Format::change($now['page_views'], $report['previous']['page_views']) : null;

        return __('analytics.article_trend.views', ['count' => Format::count($now['page_views'])])
            .($change !== null ? ' ('.Format::cell($change, 'change').')' : '')
            .' · '.__('analytics.article_trend.visitors', ['count' => Format::count($now['visitors'])])
            .' · '.__('analytics.article_trend.engaged', ['time' => Format::duration($now['avg_engaged_seconds'])])
            .' · '.__('analytics.article_trend.read_75', ['percent' => $now['read_75']]);
    }

    protected function getData(): array
    {
        $article = $this->selectedArticle();

        if ($article === null) {
            return ['datasets' => [], 'labels' => []];
        }

        $report = app(SiteReportService::class)->article($article, $this->range());

        return [
            'datasets' => [
                ['label' => __('analytics.article_trend_chart.views'), 'data' => $report['views'], 'borderColor' => '#6366f1', 'backgroundColor' => 'rgba(99,102,241,0.1)', 'fill' => true, 'tension' => 0.3],
                ['label' => __('analytics.article_trend_chart.visitors'), 'data' => $report['visitors'], 'borderColor' => '#10b981', 'backgroundColor' => 'transparent', 'tension' => 0.3],
            ],
            'labels' => $report['labels'],
        ];
    }
}
