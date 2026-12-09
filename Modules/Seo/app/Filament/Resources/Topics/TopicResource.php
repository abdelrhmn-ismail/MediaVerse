<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Resources\Topics;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedResource;
use Modules\Seo\Filament\Resources\Topics\Pages\ListTopics;
use Modules\Seo\Filament\Resources\Topics\Schemas\TopicForm;
use Modules\Seo\Filament\Resources\Topics\Tables\TopicsTable;
use Modules\Seo\Models\Topic;
use UnitEnum;

/**
 * Topic hub pages of the selected site (/topic/{slug}), through TopicService.
 */
class TopicResource extends Resource
{
    use RequiresSelectedSite;
    use TranslatedResource;

    protected static string $lang = 'seo.topic';

    protected static ?string $model = Topic::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static string|UnitEnum|null $navigationGroup = 'SEO tools';

    protected static ?int $navigationSort = 15;

    protected static function editorsOnly(): bool
    {
        return true;
    }

    public static function form(Schema $schema): Schema
    {
        return TopicForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TopicsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTopics::route('/'),
        ];
    }
}
