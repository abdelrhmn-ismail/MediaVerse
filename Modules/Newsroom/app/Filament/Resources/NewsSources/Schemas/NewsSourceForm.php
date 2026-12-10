<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Resources\NewsSources\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class NewsSourceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('url')
                ->label(__('newsroom.news_source_form.url'))
                ->placeholder('https://')
                ->helperText(__('newsroom.news_source_form.url_help'))
                ->required()->maxLength(1000)
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('newsroom.news_source_form.name'))
                ->placeholder(__('newsroom.news_source_form.name_example'))
                ->helperText(__('newsroom.news_source_form.name_help'))
                ->maxLength(120),
            Toggle::make('is_active')
                ->label(__('newsroom.news_source_form.active'))
                ->default(true),
        ]);
    }
}
