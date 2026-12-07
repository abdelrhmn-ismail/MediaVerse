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
                ->label('Upload')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalHeading('Upload to the media library')
                ->modalSubmitActionLabel('Upload')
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
                        ->helperText('Images (JPEG, PNG, WebP, GIF, AVIF) and videos (MP4, WebM). Photos are saved as WebP.')
                        ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => app(MediaLibraryService::class)->upload($file)->path),
                ])
                ->action(function (array $data): void {
                    $count = count((array) ($data['files'] ?? []));

                    Notification::make()->success()->title($count === 1 ? '1 file uploaded' : "{$count} files uploaded")->send();
                }),
        ];
    }
}
