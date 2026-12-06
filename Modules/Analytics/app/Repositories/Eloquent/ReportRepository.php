<?php

declare(strict_types=1);

namespace Modules\Analytics\Repositories\Eloquent;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Analytics\Models\DailyStat;
use Modules\Analytics\Models\PageView;
use Modules\Analytics\Models\Visit;
use Modules\Analytics\Repositories\Contracts\ReportRepositoryInterface;

class ReportRepository implements ReportRepositoryInterface
{
    /**
     * Visit-level dimensions: column on analytics_visits => dimension name.
     */
    protected const VISIT_DIMENSIONS = [
        'source_type' => 'source_type',
        'referrer_host' => 'referrer_host',
        'search_engine' => 'search_engine',
        'social_network' => 'social_network',
        'utm_source' => 'utm_source',
        'utm_campaign' => 'utm_campaign',
        'country_code' => 'country',
        'city' => 'city',
        'device_type' => 'device_type',
        'os_name' => 'os',
        'browser_name' => 'browser',
        'language' => 'language',
        'landing_path' => 'landing_page',
        'exit_path' => 'exit_page',
    ];

    public function computeDay(CarbonInterface $date): array
    {
        $from = $date->copy()->startOfDay();
        $to = $date->copy()->endOfDay();
        $day = $from->toDateString();
        $rows = [];

        $visits = fn () => Visit::query()->whereBetween('started_at', [$from, $to]);

        // Totals
        $total = $visits()->selectRaw('COUNT(*) visits, COUNT(DISTINCT visitor_id) visitors, SUM(is_new_visitor) new_visitors, SUM(is_bounce) bounces, SUM(engaged_seconds) engaged_seconds, SUM(duration_seconds) duration_seconds')->first();
        $pageViews = PageView::query()->whereBetween('viewed_at', [$from, $to])->count();

        $rows[] = $this->row($day, 'total', '', null, [
            'page_views' => $pageViews,
            'visits' => (int) $total->visits,
            'visitors' => (int) $total->visitors,
            'new_visitors' => (int) $total->new_visitors,
            'bounces' => (int) $total->bounces,
            'engaged_seconds' => (int) $total->engaged_seconds,
            'duration_seconds' => (int) $total->duration_seconds,
        ]);

        // Visit dimensions (page views = page views of those visits)
        foreach (self::VISIT_DIMENSIONS as $column => $dimension) {
            $labelColumn = $column === 'country_code' ? ', MAX(country_name) label' : '';

            $groups = $visits()
                ->whereNotNull($column)
                ->selectRaw("{$column} value, COUNT(*) visits, COUNT(DISTINCT visitor_id) visitors, SUM(is_new_visitor) new_visitors, SUM(is_bounce) bounces, SUM(page_views_count) page_views, SUM(engaged_seconds) engaged_seconds, SUM(duration_seconds) duration_seconds{$labelColumn}")
                ->groupBy($column)
                ->get();

            foreach ($groups as $group) {
                $rows[] = $this->row($day, $dimension, (string) $group->value, $group->label ?? null, $group->only(['page_views', 'visits', 'visitors', 'new_visitors', 'bounces', 'engaged_seconds', 'duration_seconds']));
            }
        }

        // Pages and content items
        $pages = PageView::query()
            ->whereBetween('viewed_at', [$from, $to])
            ->selectRaw('path value, MAX(title) label, COUNT(*) page_views, COUNT(DISTINCT visitor_id) visitors, SUM(engaged_seconds) engaged_seconds')
            ->groupBy('path')
            ->get();

        foreach ($pages as $page) {
            $rows[] = $this->row($day, 'page', (string) $page->value, $page->label, $page->only(['page_views', 'visitors', 'engaged_seconds']));
        }

        $items = PageView::query()
            ->whereBetween('viewed_at', [$from, $to])
            ->whereNotNull('viewable_id')
            ->selectRaw('page_type, viewable_id value, MAX(title) label, COUNT(*) page_views, COUNT(DISTINCT visitor_id) visitors, SUM(engaged_seconds) engaged_seconds')
            ->groupBy('page_type', 'viewable_id')
            ->get();

        foreach ($items as $item) {
            $rows[] = $this->row($day, (string) $item->page_type, (string) $item->value, $item->label, $item->only(['page_views', 'visitors', 'engaged_seconds']));
        }

        return $rows;
    }

    public function replaceDay(CarbonInterface $date, array $rows): void
    {
        DB::transaction(function () use ($date, $rows): void {
            DailyStat::query()->whereDate('date', $date->toDateString())->delete();

            foreach (array_chunk($rows, 500) as $chunk) {
                DailyStat::query()->insert($chunk);
            }
        });
    }

    public function totalsSeries(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return DailyStat::query()
            ->where('dimension', 'total')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('date')
            ->get(['date', 'page_views', 'visits', 'visitors', 'new_visitors', 'bounces', 'engaged_seconds', 'duration_seconds']);
    }

    public function top(string $dimension, CarbonInterface $from, CarbonInterface $to, int $limit = 10, string $orderBy = 'page_views'): Collection
    {
        return DailyStat::query()
            ->where('dimension', $dimension)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('value, MAX(label) label, SUM(page_views) page_views, SUM(visits) visits, SUM(visitors) visitors, SUM(bounces) bounces, SUM(engaged_seconds) engaged_seconds')
            ->groupBy('value')
            ->orderByDesc(in_array($orderBy, ['page_views', 'visits', 'visitors'], true) ? $orderBy : 'page_views')
            ->limit($limit)
            ->get();
    }

    public function activeVisitors(CarbonInterface $since): int
    {
        return Visit::query()->where('last_activity_at', '>=', $since)->distinct()->count('visitor_id');
    }

    public function activePages(CarbonInterface $since, int $limit = 10): Collection
    {
        return PageView::query()
            ->where('viewed_at', '>=', $since)
            ->selectRaw('path, MAX(title) title, COUNT(*) views')
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit($limit)
            ->get();
    }

    public function itemSeries(string $dimension, string $value, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return DailyStat::query()
            ->where('dimension', $dimension)
            ->where('value', $value)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('date')
            ->get(['date', 'page_views', 'visitors', 'engaged_seconds']);
    }

    public function latestVisits(int $limit = 15): Collection
    {
        return Visit::query()
            ->latest('last_activity_at')
            ->limit($limit)
            ->get(['id', 'started_at', 'last_activity_at', 'source_type', 'search_engine', 'social_network', 'utm_campaign', 'referrer_host', 'device_type', 'browser_name', 'os_name', 'country_code', 'country_name', 'city', 'landing_path', 'exit_path', 'page_views_count', 'is_new_visitor']);
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @return array<string, mixed>
     */
    protected function row(string $date, string $dimension, string $value, ?string $label, array $metrics): array
    {
        $now = now();

        return array_merge([
            'date' => $date,
            'dimension' => $dimension,
            'value' => mb_substr($value, 0, 500),
            'label' => $label !== null ? mb_substr($label, 0, 255) : null,
            'page_views' => 0,
            'visits' => 0,
            'visitors' => 0,
            'new_visitors' => 0,
            'bounces' => 0,
            'engaged_seconds' => 0,
            'duration_seconds' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ], array_map('intval', $metrics));
    }
}
