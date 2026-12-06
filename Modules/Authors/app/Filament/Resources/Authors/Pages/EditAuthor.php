<?php

declare(strict_types=1);

namespace Modules\Authors\Filament\Resources\Authors\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Authors\Filament\Resources\Authors\AuthorResource;
use Modules\Authors\Models\Author;
use Modules\Authors\Services\AuthorService;
use Modules\Seo\Services\SeoService;

/**
 * @property Author $record
 */
class EditAuthor extends EditRecord
{
    protected static string $resource = AuthorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->using(fn (Author $record) => app(AuthorService::class)->delete($record)),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['seo'] = app(SeoService::class)->formStateFor($this->record);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Author $record */
        return app(AuthorService::class)->update($record, $data);
    }
}
