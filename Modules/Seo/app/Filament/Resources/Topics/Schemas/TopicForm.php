<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Resources\Topics\Schemas;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;

class TopicForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                TextInput::make('name')->label(__('seo.topic_form.name'))->placeholder(__('seo.topic_form.name_example'))->required()->maxLength(80),
                TextInput::make('slug')->label(__('seo.topic_form.slug'))->helperText(__('seo.topic_form.slug_help'))->maxLength(100),
            ]),
            TagsInput::make('terms')
                ->label(__('seo.topic_form.terms'))
                ->placeholder(__('seo.topic_form.terms_example'))
                ->helperText(__('seo.topic_form.terms_help'))
                ->columnSpanFull(),
            RichEditor::make('intro')
                ->label(__('seo.topic_form.intro'))
                ->toolbarButtons(['bold', 'italic'])
                ->helperText(__('seo.topic_form.intro_help'))
                ->columnSpanFull(),
            Grid::make(2)->schema([
                TextInput::make('market_symbol')->label(__('seo.topic_form.market_symbol'))->placeholder('BTC/USD')->helperText(__('seo.topic_form.market_symbol_help'))->maxLength(40),
                Toggle::make('is_active')->label(__('seo.topic_form.is_active'))->helperText(__('seo.topic_form.is_active_help')),
            ]),
        ]);
    }
}
