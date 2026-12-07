<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets\Concerns;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Modules\Analytics\Data\DateRange;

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
}
