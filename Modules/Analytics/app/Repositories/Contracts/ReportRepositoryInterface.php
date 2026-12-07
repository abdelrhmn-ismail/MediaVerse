<?php

declare(strict_types=1);

namespace Modules\Analytics\Repositories\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Daily roll-ups and report queries on the site database.
 * Reports read the roll-up tables; only realtime reads the raw visits.
 */
interface ReportRepositoryInterface
{
    /** Every number column of analytics_daily_stats (summed by the reports). */
    public const METRICS = [
        'page_views', 'visits', 'visitors', 'new_visitors', 'bounces', 'engaged_seconds', 'duration_seconds',
        'scroll_25', 'scroll_50', 'scroll_75', 'scroll_100',
        'time_0_10', 'time_10_30', 'time_30_60', 'time_60_180', 'time_180_plus',
    ];

    /** Separator of the two paths in a "next_page" row value ("/from → /to"). */
    public const NEXT_PAGE_SEPARATOR = ' → ';

    /**
     * Compute all daily stat rows of one day from the raw tables.
     *
     * @return list<array<string, mixed>>
     */
    public function computeDay(CarbonInterface $date): array;

    /** Replace the stored rows of one day. */
    public function replaceDay(CarbonInterface $date, array $rows): void;

    /**
     * Goal rows of one day (analytics_daily_goals) from the raw events.
     *
     * @param  string  $articleMorphClass  viewable type of articles (goals per article)
     * @return list<array<string, mixed>>
     */
    public function computeGoalsDay(CarbonInterface $date, string $articleMorphClass): array;

    public function replaceGoalsDay(CarbonInterface $date, array $rows): void;

    /**
     * Search term rows of one day (analytics_daily_searches) from the raw events.
     *
     * @return list<array<string, mixed>>
     */
    public function computeSearchesDay(CarbonInterface $date): array;

    public function replaceSearchesDay(CarbonInterface $date, array $rows): void;

    /** Daily totals between two dates (dimension "total"). @return Collection<int, object> */
    public function totalsSeries(CarbonInterface $from, CarbonInterface $to): Collection;

    /** Summed metrics of one dimension's values between two dates, biggest first. @return Collection<int, object> */
    public function top(string $dimension, CarbonInterface $from, CarbonInterface $to, int $limit = 10, string $orderBy = 'page_views'): Collection;

    /** Like top(), only values starting with $prefix (e.g. "EG|" for the cities of Egypt). @return Collection<int, object> */
    public function topWithPrefix(string $dimension, string $prefix, CarbonInterface $from, CarbonInterface $to, int $limit = 10, string $orderBy = 'page_views'): Collection;

    /**
     * Summed metrics of the given values of one dimension (e.g. the previous period of a top list).
     *
     * @param  list<string|int>  $values
     * @return Collection<string, object> keyed by value
     */
    public function forValues(string $dimension, array $values, CarbonInterface $from, CarbonInterface $to): Collection;

    /**
     * Every metric of one dimension summed over all its values (e.g. "total", "page_total").
     *
     * @return array<string, int>
     */
    public function sum(string $dimension, CarbonInterface $from, CarbonInterface $to): array;

    /** Visits per weekday (1 = Sunday ... 7 = Saturday) and hour. @return Collection<int, object> */
    public function heatmap(CarbonInterface $from, CarbonInterface $to): Collection;

    /** Events and converting visits per goal. @return Collection<int, object> */
    public function goalTotals(CarbonInterface $from, CarbonInterface $to): Collection;

    /** Events and converting visits per goal and value of a dimension (source_type, article, page). @return Collection<int, object> */
    public function goalBreakdown(string $dimension, CarbonInterface $from, CarbonInterface $to): Collection;

    /** Internal search terms, most searched first (or only those that found nothing). @return Collection<int, object> */
    public function searchTerms(CarbonInterface $from, CarbonInterface $to, int $limit = 10, bool $withoutResultsOnly = false): Collection;

    /** Visitors active since $since (raw data). */
    public function activeVisitors(CarbonInterface $since): int;

    /** Most viewed pages since $since (raw data). @return Collection<int, object> */
    public function activePages(CarbonInterface $since, int $limit = 10): Collection;

    /** Active visitors since $since per source_type, country, device_type or referrer_host (raw data). @return Collection<int, object> */
    public function activeBreakdown(CarbonInterface $since, string $dimension, int $limit = 8): Collection;

    /**
     * Most recent visits, newest first (realtime feed).
     *
     * @return Collection<int, \Modules\Analytics\Models\Visit>
     */
    public function latestVisits(int $limit = 15): Collection;

    /**
     * Daily rows of one item of a dimension (e.g. dimension "article", value = article id).
     *
     * @return Collection<int, \Modules\Analytics\Models\DailyStat>
     */
    public function itemSeries(string $dimension, string $value, CarbonInterface $from, CarbonInterface $to): Collection;
}
