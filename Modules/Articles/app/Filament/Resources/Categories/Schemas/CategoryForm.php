<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Resources\Categories\Schemas;

use Modules\Core\Enums\MediaFolder;
use Filament\Forms\Components\ColorPicker;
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
use Modules\Core\Filament\MediaUpload;
use Modules\Media\Filament\LibraryPicker;
use Modules\Seo\Filament\SeoFields;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Tabs::make()->persistTabInQueryString()->tabs([
                Tab::make('Details')->label(__('articles.category_form.details'))->icon(Heroicon::OutlinedFolder)->schema([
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
                            ->helperText(__('articles.category_form.used_url_made_unique_automatically'))
                            ->maxLength(100)
                            ->alphaDash()
                            ->live(onBlur: true),

                        Select::make('parent_id')
                            ->label(__('articles.category_form.parent_category'))
                            ->helperText(__('articles.category_form.empty_main_category_pick_one_make'))
                            ->options(fn (?Category $record) => app(CategoryRepositoryInterface::class)->roots($record?->id)->pluck('name', 'id'))
                            ->searchable()
                            ->live(),

                        TextInput::make('sort_order')
                            ->label(__('articles.category_form.order'))
                            ->numeric()
                            ->minValue(0)
                            ->helperText(__('articles.category_form.lower_numbers_come_first_empty_last')),

                        Textarea::make('description')->rows(3)->maxLength(1000)->columnSpanFull(),

                        ColorPicker::make('color'),

                        LibraryPicker::on(MediaUpload::image('image', MediaFolder::Categories, name: fn (Get $get) => $get('name'))),

                        Toggle::make('is_active')->label(__('articles.category_form.active'))->default(true),
                        Toggle::make('show_in_menu')->label(__('articles.category_form.show_menu'))->default(true),
                        Toggle::make('is_featured')->label(__('articles.category_form.featured_home_page')),
                    ]),
                ]),

                Tab::make('SEO')->label(__('articles.category_form.seo'))->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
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
