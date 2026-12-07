<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\SiteReportService;

/** Time on site: how many visits and page views fall in each engaged time bucket. */
class TimeBucketsChart extends ChartWidget
{
    use ReadsPeriod;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 2;

    protected ?string $heading = 'Engaged time';

    protected ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $now = app(SiteReportService::class)->timeOnSite($this->range())['current'];

        return [
            'datasets' => [
                ['label' => 'Visits', 'data' => array_values($now['visit_buckets']), 'backgroundColor' => '#6366f1'],
                ['label' => 'Page views', 'data' => array_values($now['page_buckets']), 'backgroundColor' => '#10b981'],
            ],
            'labels' => array_keys($now['visit_buckets']),
        ];
    }
}
