<?php

declare(strict_types=1);

namespace Modules\Authors\Filament\Resources\Authors\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Modules\Authors\Models\Author;
use Modules\Authors\Services\AuthorService;
use Modules\Core\Filament\Tables\TableActions;
use Modules\Core\Support\SiteMedia;

class AuthorsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('articles'))
            ->columns([
                ImageColumn::make('avatar')->disk(SiteMedia::diskName())->circular(),
                TextColumn::make('name')->description(fn (Author $record) => $record->job_title)->searchable()->sortable(),
                TextColumn::make('articles_count')->label(__('authors.authors_table.articles'))->sortable(),
                IconColumn::make('is_active')->label(__('authors.authors_table.active'))->boolean(),
            ])
            ->defaultSort('name')
            ->filters([
                TernaryFilter::make('is_active')->label(__('authors.authors_table.active')),
            ])
            ->recordActions([
                TableActions::menu([
                    EditAction::make(),
                    DeleteAction::make()->using(fn (Author $record) => app(AuthorService::class)->delete($record)),
                ]),
            ]);
    }
}
