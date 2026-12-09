<?php

declare(strict_types=1);

namespace Modules\Media\Filament\Resources\Media\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Modules\Core\Support\SiteMedia;
use Modules\Media\Filament\Resources\Media\MediaResource;
use Modules\Media\Services\MediaLibraryService;

class ListMedia extends ListRecords
{
    protected static string $resource = MediaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload')
                ->label(__('media.list_media.upload'))
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalHeading(__('media.list_media.upload_media_library'))
                ->modalSubmitActionLabel(__('media.list_media.upload'))
                ->schema([
                    // Each file is saved by the service through SiteMedia (WebP for photos, SEO name).
                    FileUpload::make('files')
                        ->hiddenLabel()
                        ->multiple()
                        ->required()
                        ->maxParallelUploads(4)
                        ->disk(SiteMedia::diskName())
                        ->visibility('public')
                        ->acceptedFileTypes([...config('media.images.accepted'), ...config('media.videos.accepted')])
                        ->maxSize(max((int) config('media.images.max_kb'), (int) config('media.videos.max_kb')))
                        ->helperText(__('media.list_media.images_jpeg_png_webp_gif_avif'))
                        ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => app(MediaLibraryService::class)->upload($file)->path),
                ])
                ->action(function (array $data): void {
                    $count = count((array) ($data['files'] ?? []));

                    Notification::make()->success()->title(trans_choice('media.uploaded', $count, ['count' => $count]))->send();
                }),
        ];
    }
}
