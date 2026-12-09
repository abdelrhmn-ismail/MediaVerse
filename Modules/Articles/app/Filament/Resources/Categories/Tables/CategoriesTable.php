<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Resources\Categories\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\CategoryService;
use Modules\Core\Filament\Tables\TableActions;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Tree order: each main category followed by its sub-categories.
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with('parent')
                ->withCount(['articles', 'children'])
                ->orderByRaw('COALESCE((SELECT p.sort_order FROM categories p WHERE p.id = categories.parent_id), categories.sort_order)')
                ->orderByRaw('COALESCE(categories.parent_id, categories.id)')
                ->orderByRaw('categories.parent_id IS NOT NULL')
                ->orderBy('sort_order'))
            ->columns([
                ColorColumn::make('color')->label(''),
                TextColumn::make('name')
                    ->formatStateUsing(fn (Category $record) => $record->isRoot() ? $record->name : '— '.$record->name)
                    ->weight(fn (Category $record) => $record->isRoot() ? 'bold' : null)
                    ->description(fn (Category $record) => '/'.$record->path())
                    ->searchable(),
                TextColumn::make('parent.name')->label(__('articles.categories_table.parent'))->placeholder(__('articles.categories_table.main_category')),
                TextColumn::make('articles_count')->label(__('articles.categories_table.articles')),
                TextColumn::make('children_count')->label(__('articles.categories_table.sub_categories'))->toggleable(),
                TextColumn::make('sort_order')->label(__('articles.categories_table.order'))->toggleable(),
                IconColumn::make('is_active')->label(__('articles.categories_table.active'))->boolean(),
                IconColumn::make('show_in_menu')->label(__('articles.categories_table.menu'))->boolean()->toggleable(),
            ])
            ->filters([
                TernaryFilter::make('main')
                    ->label(__('articles.categories_table.level'))
                    ->placeholder(__('articles.categories_table.all'))
                    ->trueLabel(__('articles.categories_table.main_categories'))
                    ->falseLabel(__('articles.categories_table.sub_categories'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereNull('parent_id'),
                        false: fn (Builder $query) => $query->whereNotNull('parent_id'),
                    ),
                SelectFilter::make('parent_id')->label(__('articles.categories_table.parent'))->relationship('parent', 'name', fn (Builder $query) => $query->whereNull('parent_id')),
                TernaryFilter::make('is_active')->label(__('articles.categories_table.active')),
            ])
            ->recordActions([
                TableActions::menu([
                    EditAction::make(),
                    DeleteAction::make()->using(fn (Category $record) => app(CategoryService::class)->delete($record)),
                ]),
            ])
            ->paginated([25, 50, 100]);
    }
}
