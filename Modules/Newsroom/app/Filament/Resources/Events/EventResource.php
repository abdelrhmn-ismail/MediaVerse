<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Resources\Events;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedResource;
use Modules\Newsroom\Filament\Resources\Events\Pages\ListEvents;
use Modules\Newsroom\Filament\Resources\Events\Schemas\EventForm;
use Modules\Newsroom\Filament\Resources\Events\Tables\EventsTable;
use Modules\Newsroom\Models\Event;
use UnitEnum;

/**
 * The site's event calendar: the newsroom writes a preview before each event and a news piece
 * on the day (EventService). Events are added here or read from the calendars switched on in
 * Settings › Newsroom.
 */
class EventResource extends Resource
{
    use RequiresSelectedSite;
    use TranslatedResource;

    protected static string $lang = 'newsroom.event';

    protected static ?string $model = Event::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $slug = 'event-calendar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 15;

    protected static function editorsOnly(): bool
    {
        return true;
    }

    public static function form(Schema $schema): Schema
    {
        return EventForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EventsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEvents::route('/'),
        ];
    }
}
