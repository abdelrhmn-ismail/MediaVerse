<?php

declare(strict_types=1);

namespace Modules\Media\Filament\Resources\Media\Actions;

use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;
use Modules\Media\Models\Media;
use Modules\Media\Services\MediaLibraryService;

/**
 * Delete for a library file (list and edit page): the confirmation shows where the file is
 * used, and the service refuses to delete a file that is still in use.
 */
class MediaDeleteAction
{
    public static function configure(DeleteAction $action): DeleteAction
    {
        return $action
            ->modalDescription(function (Media $record): string {
                $library = app(MediaLibraryService::class);
                $usages = $library->usages($record->path);

                return $usages === []
                    ? 'The file is not used anywhere. It will be removed from the site for good.'
                    : 'This file is used by '.$library->describeUsages($usages).', so it cannot be deleted. Replace it there first.';
            })
            ->using(function (Media $record, DeleteAction $action): bool {
                try {
                    app(MediaLibraryService::class)->delete($record);
                } catch (ValidationException $e) {
                    Notification::make()
                        ->danger()
                        ->title('File not deleted')
                        ->body((string) collect($e->errors())->flatten()->first())
                        ->send();

                    $action->cancel();
                }

                return true;
            });
    }
}
