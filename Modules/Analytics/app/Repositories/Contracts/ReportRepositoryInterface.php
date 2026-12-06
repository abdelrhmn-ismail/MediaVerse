<?php

declare(strict_types=1);

namespace Modules\Analytics\Repositories\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Daily roll-ups and report queries on the site database.
 */
interface ReportRepositoryInterface
{
    /**
     * Compute all daily stat rows of one day from the raw tables.
     *
     * @return list<array<string, mixed>>
     */
    public function computeDay(CarbonInterface $date): array;

    /** Replace the stored rows of one day. */
    public function replaceDay(CarbonInterface $date, array $rows): void;

    /** Daily totals between two dates (dimension "total"). @return Collection<int, object> */
    public function totalsSeries(CarbonInterface $from, CarbonInterface $to): Collection;

    /** Summed metrics of one dimension's values between two dates, biggest first. @return Collection<int, object> */
    public function top(string $dimension, CarbonInterface $from, CarbonInterface $to, int $limit = 10, string $orderBy = 'page_views'): Collection;

    /** Visitors active since $since (raw data). */
    public function activeVisitors(CarbonInterface $since): int;

    /** Most viewed pages since $since (raw data). @return Collection<int, object> */
    public function activePages(CarbonInterface $since, int $limit = 10): Collection;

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
