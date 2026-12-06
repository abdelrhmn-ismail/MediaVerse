<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\Widget;
use Modules\Analytics\Enums\SourceType;
use Modules\Analytics\Services\AnalyticsReportService;

/**
 * Selected site: who is on the site right now. Refreshes every 15 seconds.
 * Reads the raw visit tables, so it is live (the other widgets read daily roll-ups).
 */
class RealtimeWidget extends Widget
{
    protected static bool $isDiscovered = false;

    protected static ?int $sort = 2;

    protected string $view = 'analytics::filament.widgets.realtime';

    protected int|string|array $columnSpan = 'full';

    /** Show the latest visits feed (Realtime page) or only the summary (home dashboard). */
    public bool $withFeed = false;

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $reports = app(AnalyticsReportService::class);

        return [
            'activeNow' => $reports->realtimeVisitors(5),
            'activeHalfHour' => $reports->realtimeVisitors(30),
            'pages' => $reports->realtimePages(30),
            'visits' => $this->withFeed ? $reports->latestVisits(20)->map(fn ($visit) => [
                'time' => $visit->last_activity_at?->diffForHumans(short: true),
                'source' => $this->source($visit->source_type)?->getLabel() ?? 'Unknown',
                'sourceColor' => $this->source($visit->source_type)?->chartColor() ?? '#64748b',
                'from' => $visit->search_engine ?? $visit->social_network ?? $visit->utm_campaign ?? $visit->referrer_host,
                'device' => trim(ucfirst((string) $visit->device_type).' · '.$visit->os_name.' · '.$visit->browser_name, ' ·'),
                'place' => trim(collect([$visit->city, $visit->country_name])->filter()->implode(', ')) ?: 'Unknown location',
                'landing' => $visit->landing_path,
                'pages' => $visit->page_views_count,
                'new' => $visit->is_new_visitor,
            ])->all() : [],
        ];
    }

    protected function source(mixed $value): ?SourceType
    {
        return $value instanceof SourceType ? $value : SourceType::tryFrom((string) $value);
    }
}
