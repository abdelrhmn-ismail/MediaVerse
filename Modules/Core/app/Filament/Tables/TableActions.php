<?php

declare(strict_types=1);

namespace Modules\Core\Filament\Tables;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;

/**
 * Row actions look the same in every table: one "Actions" button that opens a menu.
 *
 *   ->recordActions([TableActions::menu([EditAction::make(), DeleteAction::make()->using(...)])])
 */
class TableActions
{
    /** @param  array<Action|ActionGroup>  $actions */
    public static function menu(array $actions): ActionGroup
    {
        return ActionGroup::make($actions)
            ->label(__('common.table.actions'))
            ->icon(Heroicon::ChevronDown)
            ->iconPosition('after')
            ->color('gray')
            ->size(Size::Small)
            ->button();
    }
}
