<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets\Concerns;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Modules\Analytics\Data\DateRange;
use Modules\Analytics\Services\SiteReportService;

/**
 * Widgets on the analytics pages read the date range (and "compare") from the page filter.
 */
trait ReadsPeriod
{
    use InteractsWithPageFilters;

    protected function range(): DateRange
    {
        return DateRange::fromFilters($this->pageFilters);
    }

    /** The article picked in the page filter (Articles page), or the most read one of the range. */
    protected function selectedArticle(): ?string
    {
        $picked = $this->pageFilters['article'] ?? null;

        if (is_scalar($picked) && ctype_digit((string) $picked)) {
            return (string) $picked;
        }

        $first = array_key_first(app(SiteReportService::class)->articleOptions($this->range()));

        return $first !== null ? (string) $first : null;
    }
}
