<?php

declare(strict_types=1);

namespace Modules\Media\Filament\Resources\Media;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Media\Filament\Resources\Media\Pages\EditMedia;
use Modules\Media\Filament\Resources\Media\Pages\ListMedia;
use Modules\Media\Filament\Resources\Media\Schemas\MediaForm;
use Modules\Media\Filament\Resources\Media\Tables\MediaTable;
use Modules\Media\Models\Media;
use UnitEnum;

/**
 * The site's media library: every image and file of the site in one place. Files are added by
 * any upload in the admin (or the "Upload" button here); each has a title, alt text, caption,
 * credit and a "where used" list.
 */
class MediaResource extends Resource
{
    use RequiresSelectedSite;

    protected static ?string $model = Media::class;

    protected static ?string $slug = 'media';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Media library';

    protected static ?string $modelLabel = 'media file';

    protected static ?string $pluralModelLabel = 'media library';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Media';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return MediaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MediaTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false; // files come in through the "Upload" action, which goes through the service
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMedia::route('/'),
            'edit' => EditMedia::route('/{record}/edit'),
        ];
    }
}
