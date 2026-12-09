<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\Widget;
use Modules\Analytics\Enums\SourceType;
use Modules\Analytics\Services\AnalyticsReportService;
use Modules\Analytics\Services\SiteReportService;
use Modules\Analytics\Support\Countries;
use Modules\Analytics\Support\Label;

/**
 * Selected site: who is on the site right now (last 5 minutes): how many, which pages,
 * where they came from, their countries and devices. Reads the raw visit tables, so it is live
 * (the other widgets read daily roll-ups). On the Realtime page it refreshes every 15 seconds.
 */
class RealtimeWidget extends Widget
{
    protected static bool $isDiscovered = false;

    protected static ?int $sort = 2;

    protected string $view = 'analytics::filament.widgets.realtime';

    protected int|string|array $columnSpan = 'full';

    /** Realtime page: the full view with the latest visits feed, refreshed every 15 seconds. Home: the summary only. */
    public bool $withFeed = false;

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $realtime = app(SiteReportService::class)->realtime(5);

        return [
            'activeNow' => $realtime['now'],
            'activeHalfHour' => $realtime['halfHour'],
            'pages' => $realtime['pages'],
            'sources' => $realtime['sources'],
            'countries' => $realtime['countries'],
            'devices' => $realtime['devices'],
            'visits' => $this->withFeed ? app(AnalyticsReportService::class)->latestVisits(20)->map(fn ($visit) => [
                'time' => $visit->last_activity_at?->diffForHumans(short: true),
                'source' => $this->source($visit->source_type)?->getLabel() ?? __('analytics.labels.unknown'),
                'sourceColor' => $this->source($visit->source_type)?->chartColor() ?? '#64748b',
                'from' => $visit->source_name ?? $visit->search_engine ?? $visit->social_network ?? $visit->utm_campaign ?? $visit->referrer_host,
                'device' => trim(Label::of(ucfirst((string) $visit->device_type)).' · '.$visit->os_name.' · '.$visit->browser_name, ' ·'),
                'place' => trim(collect([$visit->city, $visit->country_name])->filter()->implode(', ')) ?: __('analytics.realtime.unknown_location'),
                'flag' => Countries::flag($visit->country_code),
                'landing' => $visit->landing_path,
                'exit' => $visit->exit_path,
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
