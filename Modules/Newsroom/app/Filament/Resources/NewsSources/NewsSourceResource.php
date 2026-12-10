<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Resources\NewsSources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedResource;
use Modules\Newsroom\Enums\SourceType;
use Modules\Newsroom\Filament\Resources\NewsSources\Pages\ListNewsSources;
use Modules\Newsroom\Filament\Resources\NewsSources\Schemas\NewsSourceForm;
use Modules\Newsroom\Filament\Resources\NewsSources\Tables\NewsSourcesTable;
use Modules\Newsroom\Models\Source;
use UnitEnum;

/**
 * The news feeds the site's newsroom reads (SourceService). Google Trends and GDELT are set for
 * the whole platform in Integrations › Content sources.
 */
class NewsSourceResource extends Resource
{
    use RequiresSelectedSite;
    use TranslatedResource;

    protected static string $lang = 'newsroom.news_source';

    protected static ?string $model = Source::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $slug = 'news-sources';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRss;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 16;

    protected static function editorsOnly(): bool
    {
        return true;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', SourceType::Rss->value);
    }

    public static function form(Schema $schema): Schema
    {
        return NewsSourceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NewsSourcesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNewsSources::route('/'),
        ];
    }
}
