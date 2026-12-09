<?php

declare(strict_types=1);

namespace Modules\Newsletter\Filament\Resources\Subscribers;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Newsletter\Filament\Resources\Subscribers\Pages\ListSubscribers;
use Modules\Newsletter\Filament\Resources\Subscribers\Tables\SubscribersTable;
use Modules\Newsletter\Models\Subscriber;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedResource;

/**
 * Newsletter sign-ups of the selected site. People sign up on the site; the admin can
 * add one by hand, unsubscribe, delete and export the list to the mailing tool.
 */
class SubscriberResource extends Resource
{
    use RequiresSelectedSite;
    use TranslatedResource;

    protected static string $lang = 'newsletter.subscriber';

    protected static ?string $model = Subscriber::class;

    protected static ?string $recordTitleAttribute = 'email';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Community';

    protected static ?int $navigationSort = 10;

    public static function table(Table $table): Table
    {
        return SubscribersTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false; // added through the "Add subscriber" action, which goes through the service
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubscribers::route('/'),
        ];
    }
}
