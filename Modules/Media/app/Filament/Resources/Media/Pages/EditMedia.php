<?php

declare(strict_types=1);

namespace Modules\Media\Filament\Resources\Media\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Modules\Media\Filament\Resources\Media\Actions\MediaDeleteAction;
use Modules\Media\Filament\Resources\Media\MediaResource;
use Modules\Media\Models\Media;
use Modules\Media\Services\MediaLibraryService;

/**
 * @property Media $record
 */
class EditMedia extends EditRecord
{
    protected static string $resource = MediaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open')
                ->label(__('media.edit_media.open_file'))
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (): ?string => $this->record->url())
                ->openUrlInNewTab(),
            MediaDeleteAction::configure(DeleteAction::make()),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Media $record */
        return app(MediaLibraryService::class)->update($record, $data);
    }

    protected function getRedirectUrl(): ?string
    {
        return null; // stay on the file after saving
    }
}
