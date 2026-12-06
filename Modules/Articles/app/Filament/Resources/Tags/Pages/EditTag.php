<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Resources\Tags\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Articles\Filament\Resources\Tags\TagResource;
use Modules\Articles\Models\Tag;
use Modules\Articles\Services\TagService;
use Modules\Seo\Services\SeoService;

/**
 * @property Tag $record
 */
class EditTag extends EditRecord
{
    protected static string $resource = TagResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->using(fn (Tag $record) => app(TagService::class)->delete($record)),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['seo'] = app(SeoService::class)->formStateFor($this->record);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Tag $record */
        return app(TagService::class)->update($record, $data);
    }
}
