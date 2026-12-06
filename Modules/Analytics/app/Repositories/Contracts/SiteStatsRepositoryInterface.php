<?php

declare(strict_types=1);

namespace Modules\Analytics\Repositories\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Daily totals per site in the central database (the "All sites" view).
 */
interface SiteStatsRepositoryInterface
{
    public function upsertDay(string $siteId, CarbonInterface $date, array $metrics): void;

    /** Rows between two dates, all sites. @return Collection<int, object> */
    public function between(CarbonInterface $from, CarbonInterface $to): Collection;

    /** Summed metrics per site between two dates. @return Collection<string, object> keyed by tenant_id */
    public function totalsPerSite(CarbonInterface $from, CarbonInterface $to): Collection;
}
