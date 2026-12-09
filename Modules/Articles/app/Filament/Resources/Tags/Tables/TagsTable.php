<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Resources\Tags\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Articles\Models\Tag;
use Modules\Articles\Services\TagService;
use Modules\Core\Filament\Tables\TableActions;

class TagsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('articles'))
            ->columns([
                TextColumn::make('name')->description(fn (Tag $record) => '/tag/'.$record->slug)->searchable()->sortable(),
                TextColumn::make('articles_count')->label(__('articles.tags_table.articles'))->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->recordActions([
                TableActions::menu([
                    EditAction::make(),
                    DeleteAction::make()->using(fn (Tag $record) => app(TagService::class)->delete($record)),
                ]),
            ]);
    }
}
