<?php

declare(strict_types=1);

namespace Modules\Core\Filament\Tables;

use Filament\Tables\Table;

/**
 * One look and behaviour for every table in the admin (posts, categories, subscribers, sites, ...).
 * Applied to all tables with Table::configureUsing() (CoreServiceProvider); a table only adds its
 * columns, filters and TableActions::menu([...]).
 */
class TableDefaults
{
    public const PAGE_OPTIONS = [10, 20, 50, 100];

    public static function apply(Table $table): Table
    {
        return $table
            ->striped()
            ->paginationPageOptions(self::PAGE_OPTIONS)
            ->defaultPaginationPageOption(20)
            ->extremePaginationLinks()
            ->searchPlaceholder('Search…')
            ->recordActionsColumnLabel('Actions')
            ->recordActionsAlignment('end')
            // Coming back to a list keeps its search, sort and filters.
            ->persistSearchInSession()
            ->persistSortInSession()
            ->persistFiltersInSession()
            ->emptyStateHeading('Nothing here yet');
    }
}
