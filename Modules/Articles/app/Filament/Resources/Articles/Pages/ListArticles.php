<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Resources\Articles\Pages;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Modules\Articles\Services\ArticleExportService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Filament\Resources\Articles\ArticleResource;

class ListArticles extends ListRecords
{
    protected static string $resource = ArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label(__('articles.list_articles.export_csv'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn (ArticleExportService $export) => $export->csv()),
            CreateAction::make()->label(__('articles.list_articles.add_post')),
        ];
    }

    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make('All')->label(__('articles.list_articles.all'))];

        foreach (ArticleStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make($status->getLabel())
                ->icon($status->getIcon())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tabs;
    }
}
