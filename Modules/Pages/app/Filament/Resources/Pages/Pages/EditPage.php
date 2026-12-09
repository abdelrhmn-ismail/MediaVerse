<?php

declare(strict_types=1);

namespace Modules\Pages\Filament\Resources\Pages\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Modules\Pages\Filament\Resources\Pages\PageResource;
use Modules\Pages\Models\Page;
use Modules\Pages\Services\PageService;
use Modules\Seo\Services\SeoService;

/**
 * @property Page $record
 */
class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label(__('pages.edit_page.view_site'))
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (): ?string => tenant()?->url($this->record->path()))
                ->openUrlInNewTab()
                ->visible(fn (): bool => $this->record->isLive()),

            DeleteAction::make()->using(fn (Page $record) => app(PageService::class)->delete($record)),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['seo'] = app(SeoService::class)->formStateFor($this->record);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Page $record */
        try {
            return app(PageService::class)->update($record, $data);
        } catch (ValidationException $e) {
            throw PageResource::formErrors($e);
        }
    }
}
