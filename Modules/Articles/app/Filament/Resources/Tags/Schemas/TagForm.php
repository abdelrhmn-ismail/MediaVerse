<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Resources\Tags\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Modules\Seo\Filament\SeoFields;

class TagForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Tabs::make()->persistTabInQueryString()->tabs([
                Tab::make('Details')->label(__('articles.tag_form.details'))->icon(Heroicon::OutlinedTag)->schema([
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
                        TextInput::make('slug')->maxLength(100)->alphaDash()->live(onBlur: true),
                        Textarea::make('description')->rows(3)->maxLength(1000)->columnSpanFull(),
                    ]),
                ]),
                Tab::make('SEO')->label(__('articles.tag_form.seo'))->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
                    SeoFields::make(path: fn (Get $get) => 'tag/'.$get('slug'), titleField: 'name', descriptionField: 'description', bodyField: null),
                ]),
            ]),
        ]);
    }
}
