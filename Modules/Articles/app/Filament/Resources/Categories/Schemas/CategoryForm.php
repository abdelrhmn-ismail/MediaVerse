<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Modules\Articles\Models\Category;
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Core\Support\SiteMedia;
use Modules\Seo\Filament\SeoFields;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Tabs::make()->persistTabInQueryString()->tabs([
                Tab::make('Details')->icon(Heroicon::OutlinedFolder)->schema([
                    Section::make()->columns(2)->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(100)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation): void {
                                if ($operation === 'create' && blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),

                        TextInput::make('slug')
                            ->helperText('Used in the URL. Made unique automatically.')
                            ->maxLength(100)
                            ->alphaDash()
                            ->live(onBlur: true),

                        Select::make('parent_id')
                            ->label('Parent category')
                            ->helperText('Empty = main category. Pick one to make this a sub-category.')
                            ->options(fn (?Category $record) => app(CategoryRepositoryInterface::class)->roots($record?->id)->pluck('name', 'id'))
                            ->searchable()
                            ->live(),

                        TextInput::make('sort_order')
                            ->label('Order')
                            ->numeric()
                            ->minValue(0)
                            ->helperText('Lower numbers come first. Empty = last.'),

                        Textarea::make('description')->rows(3)->maxLength(1000)->columnSpanFull(),

                        ColorPicker::make('color'),

                        FileUpload::make('image')
                            ->image()
                            ->disk(SiteMedia::DISK)
                            ->directory(fn () => SiteMedia::directory('categories'))
                            ->maxSize(4096),

                        Toggle::make('is_active')->label('Active')->default(true),
                        Toggle::make('show_in_menu')->label('Show in menu')->default(true),
                        Toggle::make('is_featured')->label('Featured on the home page'),
                    ]),
                ]),

                Tab::make('SEO')->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
                    SeoFields::make(
                        path: function (Get $get): string {
                            $parent = filled($get('parent_id')) ? app(CategoryRepositoryInterface::class)->find((int) $get('parent_id')) : null;

                            return ($parent ? $parent->slug.'/' : '').$get('slug');
                        },
                        titleField: 'name',
                        descriptionField: 'description',
                        bodyField: null,
                    ),
                ]),
            ]),
        ]);
    }
}
