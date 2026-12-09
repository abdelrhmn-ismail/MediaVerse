<?php

declare(strict_types=1);

namespace Modules\Core\Filament;

use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Infolists\Components\Entry;
use Filament\Tables\Columns\Column;
use Filament\Tables\Filters\BaseFilter;

/**
 * Default labels of form fields, table columns, filters and entries that have no ->label() of
 * their own, from the shared dictionary resources/lang/{locale}/fields.php, by field name:
 * "seo.meta_title" looks for fields.seo_meta_title, then fields.meta_title. A name not in the
 * dictionary keeps Filament's own English label ("meta_title" → "Meta title").
 */
final class FieldLabels
{
    public static function register(): void
    {
        Field::configureUsing(fn (Field $field) => $field->label(fn (): string => self::for($field->getName(), (string) str($field->getName())->afterLast('.'))));
        Column::configureUsing(fn (Column $column) => $column->label(fn (): string => self::for($column->getName(), (string) str($column->getName())->beforeLast('.')->afterLast('.'))));
        BaseFilter::configureUsing(fn (BaseFilter $filter) => $filter->label(fn (): string => self::for($filter->getName(), (string) str($filter->getName())->before('.'))));
        // Actions without a label of their own: actions.{name} (Filament's built-in actions keep their own labels).
        Action::configureUsing(fn (Action $action) => $action->label(fn (): string => self::for('', (string) str($action->getName())->before('.'), 'actions')));
        Entry::configureUsing(fn (Entry $entry) => $entry->label(fn (): string => self::for($entry->getName(), (string) str($entry->getName())->afterLast('.'))));
    }

    /** @param  string  $short  the part of the name Filament builds its own label from */
    public static function for(string $name, string $short, string $file = 'fields'): string
    {
        foreach (array_filter([str_replace('.', '_', $name), $short]) as $key) {
            if (trans()->has($file.'.'.$key)) {
                return (string) __($file.'.'.$key);
            }
        }

        return (string) str($short)->kebab()->replace(['-', '_'], ' ')->ucfirst();
    }
}
