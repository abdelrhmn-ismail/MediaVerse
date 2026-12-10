<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Resources\Rules;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedResource;
use Modules\Newsroom\Filament\Resources\Rules\Pages\ListRules;
use Modules\Newsroom\Filament\Resources\Rules\Schemas\RuleForm;
use Modules\Newsroom\Filament\Resources\Rules\Tables\RulesTable;
use Modules\Newsroom\Models\Rule;
use UnitEnum;

/** The site's rules: "when this happens, do that" (RuleService). */
class RuleResource extends Resource
{
    use RequiresSelectedSite;
    use TranslatedResource;

    protected static string $lang = 'newsroom.rule';

    protected static ?string $model = Rule::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $slug = 'rules';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 18;

    protected static function editorsOnly(): bool
    {
        return true;
    }

    public static function form(Schema $schema): Schema
    {
        return RuleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RulesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRules::route('/'),
        ];
    }
}
