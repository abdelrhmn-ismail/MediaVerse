<?php

declare(strict_types=1);

namespace Modules\Analytics\Repositories\Eloquent;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Analytics\Enums\EventType;
use Modules\Analytics\Models\DailyGoal;
use Modules\Analytics\Models\DailySearch;
use Modules\Analytics\Models\DailyStat;
use Modules\Analytics\Models\Event;
use Modules\Analytics\Models\PageView;
use Modules\Analytics\Models\Visit;
use Modules\Analytics\Repositories\Contracts\ReportRepositoryInterface;

class ReportRepository implements ReportRepositoryInterface
{
    /** At most this many "from → to" pairs are kept per day. */
    protected const NEXT_PAGE_LIMIT = 1000;

    protected const SCREEN_SIZE = "CASE WHEN screen_width < 576 THEN 'Phone (under 576 px)'"
        ." WHEN screen_width < 768 THEN 'Large phone (576-767 px)'"
        ." WHEN screen_width < 992 THEN 'Tablet (768-991 px)'"
        ." WHEN screen_width < 1200 THEN 'Small laptop (992-1199 px)'"
        ." WHEN screen_width < 1600 THEN 'Laptop (1200-1599 px)'"
        ." ELSE 'Large screen (1600 px and up)' END";

    /**
     * Visit-level dimensions: dimension => [value expression, label expression or null, condition or null].
     * Without a condition, rows where the value is NULL are left out.
     *
     * @return array<string, array{0: string, 1: ?string, 2: ?string}>
     */
    protected function visitDimensions(): array
    {
        return [
            'source_type' => ['source_type', null, null],
            'referrer_host' => ['referrer_host', null, null],
            'search_engine' => ['search_engine', null, null],
            'social_network' => ['social_network', null, null],
            'ai_assistant' => ['source_name', null, "source_type = 'ai' AND source_name IS NOT NULL"],
            'news_source' => ['source_name', null, "source_type = 'news' AND source_name IS NOT NULL"],
            'utm_source' => ['utm_source', null, null],
            'utm_medium' => ['utm_medium', null, null],
            'utm_campaign' => ['utm_campaign', null, null],
            'utm' => [
                "CONCAT_WS(' / ', COALESCE(utm_source, '(not set)'), COALESCE(utm_medium, '(not set)'), COALESCE(utm_campaign, '(not set)'))",
                null,
                'utm_source IS NOT NULL OR utm_medium IS NOT NULL OR utm_campaign IS NOT NULL',
            ],
            'country' => ['country_code', 'MAX(country_name)', null],
            'city' => ['city', null, null],
            'country_city' => ["CONCAT(country_code, '|', city)", 'MAX(city)', 'country_code IS NOT NULL AND city IS NOT NULL'],
            'device_type' => ['device_type', null, null],
            'os' => ['os_name', null, null],
            'browser' => ['browser_name', null, null],
            'language' => ['language', null, null],
            'screen_size' => [self::SCREEN_SIZE, null, 'screen_width IS NOT NULL'],
            'screen' => ["CONCAT(screen_width, 'x', screen_height)", null, 'screen_width IS NOT NULL AND screen_height IS NOT NULL'],
            'hour' => ['HOUR(started_at)', null, 'started_at IS NOT NULL'],
            'landing_page' => ['landing_path', null, null],
            'exit_page' => ['exit_path', null, null],
        ];
    }

    public function computeDay(CarbonInterface $date): array
    {
        $from = $date->copy()->startOfDay();
        $to = $date->copy()->endOfDay();
        $day = $from->toDateString();
        $rows = [];

        $visits = fn () => Visit::query()->whereBetween('started_at', [$from, $to]);
        $pageViews = fn () => PageView::query()->whereBetween('viewed_at', [$from, $to]);

        // Totals (visit metrics + engaged time buckets of visits)
        $total = $visits()->selectRaw('COUNT(*) visits, COUNT(DISTINCT visitor_id) visitors, SUM(is_new_visitor) new_visitors, SUM(is_bounce) bounces, SUM(engaged_seconds) engaged_seconds, SUM(duration_seconds) duration_seconds, '.$this->timeBuckets('engaged_seconds'))->first();

        $rows[] = $this->row($day, 'total', '', null, ['page_views' => $pageViews()->count()] + $this->metricsOf($total, ['visits', 'visitors', 'new_visitors', 'bounces', 'engaged_seconds', 'duration_seconds', ...self::timeColumns()]));

        // Visit dimensions (page views = page views of those visits)
        foreach ($this->visitDimensions() as $dimension => [$expression, $labelExpression, $condition]) {
            $groups = $visits()
                ->whereRaw($condition !== null ? "({$condition})" : "{$expression} IS NOT NULL")
                ->selectRaw("{$expression} value, ".($labelExpression !== null ? "{$labelExpression} label, " : '').'COUNT(*) visits, COUNT(DISTINCT visitor_id) visitors, SUM(is_new_visitor) new_visitors, SUM(is_bounce) bounces, SUM(page_views_count) page_views, SUM(engaged_seconds) engaged_seconds, SUM(duration_seconds) duration_seconds, '.$this->timeBuckets('engaged_seconds'))
                ->groupByRaw($expression)
                ->get();

            foreach ($groups as $group) {
                $rows[] = $this->row($day, $dimension, (string) $group->value, $group->label ?? null, $this->metricsOf($group, ['page_views', 'visits', 'visitors', 'new_visitors', 'bounces', 'engaged_seconds', 'duration_seconds', ...self::timeColumns()]));
            }
        }

        // Page-level metrics: views, visitors, visits, engaged time, scroll depth and time buckets of the page views.
        $pageMetrics = 'COUNT(*) page_views, COUNT(DISTINCT visitor_id) visitors, COUNT(DISTINCT visit_id) visits, SUM(engaged_seconds) engaged_seconds, '.$this->scrollBuckets('scroll_depth').', '.$this->timeBuckets('engaged_seconds');
        $pageColumns = ['page_views', 'visitors', 'visits', 'engaged_seconds', ...self::scrollColumns(), ...self::timeColumns()];

        // All page views of the day in one row (overall scroll depth and time per page).
        $all = $pageViews()->selectRaw($pageMetrics)->first();
        $rows[] = $this->row($day, 'page_total', '', null, $this->metricsOf($all, $pageColumns));

        foreach ($pageViews()->selectRaw("path value, MAX(title) label, {$pageMetrics}")->groupBy('path')->get() as $page) {
            $rows[] = $this->row($day, 'page', (string) $page->value, $page->label, $this->metricsOf($page, $pageColumns));
        }

        // Content items: dimension = page type (article, category, tag, author, page), value = id.
        $items = $pageViews()
            ->whereNotNull('viewable_id')
            ->whereNotNull('page_type')
            ->selectRaw("page_type, viewable_id value, MAX(title) label, {$pageMetrics}")
            ->groupBy('page_type', 'viewable_id')
            ->get();

        foreach ($items as $item) {
            $rows[] = $this->row($day, (string) $item->page_type, (string) $item->value, $item->label, $this->metricsOf($item, $pageColumns));
        }

        // Articles by source type and by country of the visit ("{article id}|{source}", "{article id}|{country}").
        $articleViews = fn () => PageView::query()
            ->from('analytics_page_views', 'pv')
            ->join('analytics_visits as v', 'v.id', '=', 'pv.visit_id')
            ->where('pv.page_type', 'article')
            ->whereNotNull('pv.viewable_id')
            ->whereBetween('pv.viewed_at', [$from, $to]);
        $articleMetrics = 'COUNT(*) page_views, COUNT(DISTINCT pv.visitor_id) visitors, SUM(pv.engaged_seconds) engaged_seconds';

        foreach ($articleViews()->selectRaw("CONCAT(pv.viewable_id, '|', v.source_type) value, {$articleMetrics}")->groupByRaw("CONCAT(pv.viewable_id, '|', v.source_type)")->get() as $group) {
            $rows[] = $this->row($day, 'article_source', (string) $group->value, null, $this->metricsOf($group, ['page_views', 'visitors', 'engaged_seconds']));
        }

        foreach ($articleViews()->whereNotNull('v.country_code')->selectRaw("CONCAT(pv.viewable_id, '|', v.country_code) value, MAX(v.country_name) label, {$articleMetrics}")->groupByRaw("CONCAT(pv.viewable_id, '|', v.country_code)")->get() as $group) {
            $rows[] = $this->row($day, 'article_country', (string) $group->value, $group->label, $this->metricsOf($group, ['page_views', 'visitors', 'engaged_seconds']));
        }

        // Next page: which page visitors opened after each page, in the same visit.
        foreach ($this->nextPages($from, $to) as $pair) {
            $rows[] = $this->row($day, 'next_page', $pair->path.self::NEXT_PAGE_SEPARATOR.$pair->next_path, null, ['page_views' => (int) $pair->views]);
        }

        return $this->withoutDuplicates($rows);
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

    public function computeGoalsDay(CarbonInterface $date, string $articleMorphClass): array
    {
        $day = $date->toDateString();
        $now = now();
        $goals = fn () => Event::query()
            ->whereBetween('occurred_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
            ->whereIn('name', array_map(fn (EventType $goal) => $goal->value, EventType::goals()));
        $rows = [];

        $add = function (string $dimension, Collection $groups) use (&$rows, $day, $now): void {
            foreach ($groups as $group) {
                $rows[] = [
                    'date' => $day,
                    'goal' => $group->name instanceof EventType ? $group->name->value : (string) $group->getRawOriginal('name'),
                    'dimension' => $dimension,
                    'value' => mb_substr((string) ($group->value ?? ''), 0, 500),
                    'label' => null,
                    'events' => (int) $group->events,
                    'visits' => (int) $group->visits,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        };

        $metrics = 'COUNT(*) events, COUNT(DISTINCT visit_id) visits';

        $add('total', $goals()->selectRaw("name, '' value, {$metrics}")->groupBy('name')->get());
        $add('source_type', $goals()->whereNotNull('source_type')->selectRaw("name, source_type value, {$metrics}")->groupBy('name', 'source_type')->get());
        $add('article', $goals()->where('viewable_type', $articleMorphClass)->whereNotNull('viewable_id')->selectRaw("name, viewable_id value, {$metrics}")->groupBy('name', 'viewable_id')->get());
        $add('page', $goals()->whereNotNull('path')->selectRaw("name, path value, {$metrics}")->groupBy('name', 'path')->get());

        return $rows;
    }

    public function replaceGoalsDay(CarbonInterface $date, array $rows): void
    {
        DB::transaction(function () use ($date, $rows): void {
            DailyGoal::query()->whereDate('date', $date->toDateString())->delete();

            foreach (array_chunk($rows, 500) as $chunk) {
                DailyGoal::query()->insert($chunk);
            }
        });
    }

    public function computeSearchesDay(CarbonInterface $date): array
    {
        $day = $date->toDateString();
        $now = now();

        return Event::query()
            ->where('name', EventType::Search->value)
            ->whereNotNull('target')
            ->whereBetween('occurred_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
            ->selectRaw('target term, COUNT(*) searches, SUM(COALESCE(value, 0) = 0) zero_result_searches, SUM(COALESCE(value, 0)) results, COUNT(DISTINCT visitor_id) visitors')
            ->groupBy('target')
            ->get()
            ->map(fn ($row) => [
                'date' => $day,
                'term' => mb_substr((string) $row->term, 0, 191),
                'searches' => (int) $row->searches,
                'zero_result_searches' => (int) $row->zero_result_searches,
                'results' => (int) $row->results,
                'visitors' => (int) $row->visitors,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all();
    }

    public function replaceSearchesDay(CarbonInterface $date, array $rows): void
    {
        DB::transaction(function () use ($date, $rows): void {
            DailySearch::query()->whereDate('date', $date->toDateString())->delete();

            foreach (array_chunk($rows, 500) as $chunk) {
                DailySearch::query()->insert($chunk);
            }
        });
    }

    public function totalsSeries(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return DailyStat::query()
            ->where('dimension', 'total')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('date')
            ->get(['date', ...self::METRICS]);
    }

    public function top(string $dimension, CarbonInterface $from, CarbonInterface $to, int $limit = 10, string $orderBy = 'page_views'): Collection
    {
        return $this->summed($dimension, $from, $to)
            ->orderByDesc($this->orderColumn($orderBy))
            ->limit($limit)
            ->get();
    }

    public function topWithPrefix(string $dimension, string $prefix, CarbonInterface $from, CarbonInterface $to, int $limit = 10, string $orderBy = 'page_views'): Collection
    {
        return $this->summed($dimension, $from, $to)
            ->where('value', 'like', addcslashes($prefix, '\\%_').'%')
            ->orderByDesc($this->orderColumn($orderBy))
            ->limit($limit)
            ->get();
    }

    public function forValues(string $dimension, array $values, CarbonInterface $from, CarbonInterface $to): Collection
    {
        if ($values === []) {
            return collect();
        }

        return $this->summed($dimension, $from, $to)
            ->whereIn('value', array_map('strval', $values))
            ->get()
            ->keyBy(fn ($row) => (string) $row->value);
    }

    public function sum(string $dimension, CarbonInterface $from, CarbonInterface $to): array
    {
        $row = DailyStat::query()
            ->where('dimension', $dimension)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw(collect(self::METRICS)->map(fn (string $metric) => "COALESCE(SUM({$metric}), 0) {$metric}")->implode(', '))
            ->first();

        return collect(self::METRICS)->mapWithKeys(fn (string $metric) => [$metric => (int) ($row->{$metric} ?? 0)])->all();
    }

    public function heatmap(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return DailyStat::query()
            ->where('dimension', 'hour')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('DAYOFWEEK(date) weekday, CAST(value AS UNSIGNED) hour, SUM(visits) visits, SUM(page_views) page_views, COUNT(DISTINCT date) days')
            ->groupByRaw('DAYOFWEEK(date), CAST(value AS UNSIGNED)')
            ->get();
    }

    public function goalTotals(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return DailyGoal::query()
            ->where('dimension', 'total')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('goal, SUM(events) events, SUM(visits) visits')
            ->groupBy('goal')
            ->get();
    }

    public function goalBreakdown(string $dimension, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return DailyGoal::query()
            ->where('dimension', $dimension)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('goal, value, SUM(events) events, SUM(visits) visits')
            ->groupBy('goal', 'value')
            ->get();
    }

    public function searchTerms(CarbonInterface $from, CarbonInterface $to, int $limit = 10, bool $withoutResultsOnly = false): Collection
    {
        return DailySearch::query()
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('term, SUM(searches) searches, SUM(zero_result_searches) zero_result_searches, SUM(results) results, SUM(visitors) visitors')
            ->groupBy('term')
            ->when($withoutResultsOnly, fn (Builder $query) => $query->havingRaw('SUM(zero_result_searches) > 0'))
            ->orderByDesc($withoutResultsOnly ? 'zero_result_searches' : 'searches')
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

    public function activeBreakdown(CarbonInterface $since, string $dimension, int $limit = 8): Collection
    {
        [$column, $label] = match ($dimension) {
            'country' => ['country_code', 'MAX(country_name)'],
            'device_type' => ['device_type', 'NULL'],
            'referrer_host' => ['referrer_host', 'NULL'],
            default => ['source_type', 'NULL'],
        };

        return Visit::query()
            ->where('last_activity_at', '>=', $since)
            ->whereNotNull($column)
            ->selectRaw("{$column} value, {$label} label, COUNT(DISTINCT visitor_id) visitors")
            ->groupBy($column)
            ->orderByDesc('visitors')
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
            ->get(['date', 'page_views', 'visitors', 'engaged_seconds', 'scroll_75']);
    }

    public function latestVisits(int $limit = 15): Collection
    {
        return Visit::query()
            ->latest('last_activity_at')
            ->limit($limit)
            ->get(['id', 'started_at', 'last_activity_at', 'source_type', 'source_name', 'search_engine', 'social_network', 'utm_campaign', 'referrer_host', 'device_type', 'browser_name', 'os_name', 'country_code', 'country_name', 'city', 'landing_path', 'exit_path', 'page_views_count', 'is_new_visitor']);
    }

    /** Summed metrics per value of one dimension between two dates (not ordered, not limited). */
    protected function summed(string $dimension, CarbonInterface $from, CarbonInterface $to): Builder
    {
        return DailyStat::query()
            ->where('dimension', $dimension)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('value, MAX(label) label, '.collect(self::METRICS)->map(fn (string $metric) => "SUM({$metric}) {$metric}")->implode(', '))
            ->groupBy('value');
    }

    protected function orderColumn(string $orderBy): string
    {
        return in_array($orderBy, ['page_views', 'visits', 'visitors', 'engaged_seconds'], true) ? $orderBy : 'page_views';
    }

    /**
     * "from → to" page pairs of one day: the page viewed next in the same visit.
     *
     * @return list<object{path: string, next_path: string, views: int}>
     */
    protected function nextPages(CarbonInterface $from, CarbonInterface $to): array
    {
        $table = (new PageView)->getTable();

        return PageView::query()->getConnection()->select(
            "SELECT path, next_path, COUNT(*) views FROM (
                SELECT path, LEAD(path) OVER (PARTITION BY visit_id ORDER BY viewed_at, id) next_path
                FROM {$table} WHERE viewed_at BETWEEN ? AND ?
            ) pairs
            WHERE next_path IS NOT NULL AND next_path <> path
            GROUP BY path, next_path
            ORDER BY views DESC
            LIMIT ".self::NEXT_PAGE_LIMIT,
            [$from->toDateTimeString(), $to->toDateTimeString()],
        );
    }

    /** SUM() of the engaged time buckets for a seconds column. */
    protected function timeBuckets(string $column): string
    {
        return "SUM({$column} < 10) time_0_10, SUM({$column} >= 10 AND {$column} < 30) time_10_30, SUM({$column} >= 30 AND {$column} < 60) time_30_60, SUM({$column} >= 60 AND {$column} < 180) time_60_180, SUM({$column} >= 180) time_180_plus";
    }

    /** SUM() of page views that reached 25 / 50 / 75 / 100 % of the page. */
    protected function scrollBuckets(string $column): string
    {
        return "SUM({$column} >= 25) scroll_25, SUM({$column} >= 50) scroll_50, SUM({$column} >= 75) scroll_75, SUM({$column} >= 100) scroll_100";
    }

    /** @return list<string> */
    protected static function timeColumns(): array
    {
        return ['time_0_10', 'time_10_30', 'time_30_60', 'time_60_180', 'time_180_plus'];
    }

    /** @return list<string> */
    protected static function scrollColumns(): array
    {
        return ['scroll_25', 'scroll_50', 'scroll_75', 'scroll_100'];
    }

    /**
     * @param  list<string>  $columns
     * @return array<string, int>
     */
    protected function metricsOf(?object $row, array $columns): array
    {
        $metrics = [];

        foreach ($columns as $column) {
            $metrics[$column] = (int) ($row?->{$column} ?? 0);
        }

        return $metrics;
    }

    /**
     * Values are cut to 500 characters and compared without case by MySQL, so two long or
     * differently cased values can clash on the unique index: keep the first of them.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    protected function withoutDuplicates(array $rows): array
    {
        $unique = [];

        foreach ($rows as $row) {
            $unique[$row['dimension'].'|'.mb_strtolower(rtrim((string) $row['value']))] ??= $row;
        }

        return array_values($unique);
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @return array<string, mixed>
     */
    protected function row(string $date, string $dimension, string $value, ?string $label, array $metrics): array
    {
        $now = now();

        return array_merge(
            ['date' => $date, 'dimension' => $dimension, 'value' => mb_substr($value, 0, 500), 'label' => $label !== null ? mb_substr($label, 0, 255) : null],
            array_fill_keys(self::METRICS, 0),
            array_map('intval', $metrics),
            ['created_at' => $now, 'updated_at' => $now],
        );
    }
}
