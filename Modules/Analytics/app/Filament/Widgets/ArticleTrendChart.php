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

        return $article === null ? 'Article over time' : (app(SiteReportService::class)->articleOptions($this->range())[$article] ?? 'Article #'.$article);
    }

    public function getDescription(): string|Htmlable|null
    {
        $article = $this->selectedArticle();

        if ($article === null) {
            return 'No article was read in this period.';
        }

        $report = app(SiteReportService::class)->article($article, $this->range());
        $now = $report['totals'];
        $change = $report['previous'] !== null ? Format::change($now['page_views'], $report['previous']['page_views']) : null;

        return Format::count($now['page_views']).' views'
            .($change !== null ? ' ('.Format::cell($change, 'change').')' : '')
            .' · '.Format::count($now['visitors']).' visitors'
            .' · '.Format::duration($now['avg_engaged_seconds']).' engaged per view'
            .' · '.$now['read_75'].'% read to 75%';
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
                ['label' => 'Views', 'data' => $report['views'], 'borderColor' => '#6366f1', 'backgroundColor' => 'rgba(99,102,241,0.1)', 'fill' => true, 'tension' => 0.3],
                ['label' => 'Visitors', 'data' => $report['visitors'], 'borderColor' => '#10b981', 'backgroundColor' => 'transparent', 'tension' => 0.3],
            ],
            'labels' => $report['labels'],
        ];
    }
}
