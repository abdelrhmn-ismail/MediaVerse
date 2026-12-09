<?php

declare(strict_types=1);

namespace Modules\Distribution\Filament\Resources\DistributionPosts;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedResource;
use Modules\Distribution\Filament\Resources\DistributionPosts\Pages\ListDistributionPosts;
use Modules\Distribution\Filament\Resources\DistributionPosts\Tables\DistributionPostsTable;
use Modules\Distribution\Models\DistributionPost;
use UnitEnum;

/**
 * What the selected site posted where (Telegram, Bluesky, Facebook, web push), with errors and
 * "Post again". Posts are made when articles go live (Settings › Distribution).
 */
class DistributionPostResource extends Resource
{
    use RequiresSelectedSite;
    use TranslatedResource;

    protected static string $lang = 'distribution.post';

    protected static ?string $model = DistributionPost::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Community';

    protected static ?int $navigationSort = 30;

    protected static ?string $slug = 'social-posts';

    protected static function editorsOnly(): bool
    {
        return true;
    }

    public static function table(Table $table): Table
    {
        return DistributionPostsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false; // made when articles go live
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDistributionPosts::route('/'),
        ];
    }
}
