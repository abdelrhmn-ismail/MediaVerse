<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets\Concerns;

use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Widgets on the analytics dashboard read the period from the page filter.
 */
trait ReadsPeriod
{
    use InteractsWithPageFilters;

    protected function period(): string
    {
        return (string) ($this->pageFilters['period'] ?? '30d');
    }
}
