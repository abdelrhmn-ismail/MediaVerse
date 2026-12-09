<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Resources\Events\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Modules\Newsroom\Enums\EventKind;

class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->label(__('newsroom.event_form.title'))
                ->placeholder(__('newsroom.event_form.title_example'))
                ->required()->maxLength(200)
                ->columnSpanFull(),
            Grid::make(2)->schema([
                Select::make('kind')
                    ->label(__('newsroom.event_form.kind'))
                    ->options(EventKind::class)
                    ->default(EventKind::Economic->value)
                    ->required()->native(false),
                DateTimePicker::make('starts_at')
                    ->label(__('newsroom.event_form.starts_at'))
                    ->seconds(false)
                    ->required()
                    ->helperText(__('newsroom.event_form.utc')),
            ]),
            Textarea::make('details')
                ->label(__('newsroom.event_form.details'))
                ->rows(3)->maxLength(2000)
                ->helperText(__('newsroom.event_form.details_help'))
                ->columnSpanFull(),
            TagsInput::make('keywords')
                ->label(__('newsroom.event_form.keywords'))
                ->helperText(__('newsroom.event_form.keywords_help'))
                ->columnSpanFull(),
            Grid::make(2)->schema([
                Toggle::make('write_preview')->label(__('newsroom.event_form.write_preview'))->default(true)
                    ->helperText(__('newsroom.event_form.write_preview_help')),
                Toggle::make('write_result')->label(__('newsroom.event_form.write_result'))->default(true)
                    ->helperText(__('newsroom.event_form.write_result_help')),
            ]),
        ]);
    }
}
