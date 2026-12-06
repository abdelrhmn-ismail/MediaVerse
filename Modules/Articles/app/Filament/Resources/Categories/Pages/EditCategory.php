<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Resources\Categories\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Articles\Filament\Resources\Categories\CategoryResource;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\CategoryService;
use Modules\Seo\Services\SeoService;

/**
 * @property Category $record
 */
class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->using(fn (Category $record) => app(CategoryService::class)->delete($record)),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['seo'] = app(SeoService::class)->formStateFor($this->record);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Category $record */
        return app(CategoryService::class)->update($record, $data);
    }
}
