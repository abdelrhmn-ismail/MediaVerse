<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Resources\Articles\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Modules\Articles\Filament\Resources\Articles\ArticleResource;
use Modules\Articles\Models\Article;
use Modules\Articles\Services\ArticleService;
use Modules\Seo\Services\SeoService;

/**
 * @property Article $record
 */
class EditArticle extends EditRecord
{
    protected static string $resource = ArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label(__('articles.edit_article.view_site'))
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn () => tenant()?->url($this->record->path()))
                ->openUrlInNewTab()
                ->visible(fn () => $this->record->isLive()),

            DeleteAction::make()->label(__('articles.edit_article.move_trash'))->using(fn (Article $record) => app(ArticleService::class)->delete($record)),
            RestoreAction::make()->using(fn (Article $record) => app(ArticleService::class)->restore($record)),
            ForceDeleteAction::make()->using(fn (Article $record) => app(ArticleService::class)->forceDelete($record)),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [\Modules\Articles\Filament\Widgets\ArticleStatsWidget::class];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['tags'] = $this->record->tags()->pluck('tags.id')->all();
        $data['seo'] = app(SeoService::class)->formStateFor($this->record);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Article $record */
        return app(ArticleService::class)->update($record, $data, auth()->id());
    }
}
