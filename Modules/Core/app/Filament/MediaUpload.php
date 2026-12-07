<?php

declare(strict_types=1);

namespace Modules\Core\Filament;

use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Modules\Core\Support\SiteMedia;

/**
 * Upload fields for admin forms. Every image field uses these, so every upload is saved by
 * SiteMedia: on the media disk (local or Cloudflare R2), as WebP, with an SEO file name.
 *
 *   MediaUpload::image('featured_image', fn () => 'articles/'.now()->format('Y/m'), name: fn (Get $get) => $get('title'))
 *   MediaUpload::attachments(RichEditor::make('body'), 'articles/content')
 *
 * $folder and $name may be closures; Filament injects $get, $record, ... into them.
 */
class MediaUpload
{
    public static function image(string $field, string|Closure $folder, string|Closure|null $name = null, bool $optimize = true): FileUpload
    {
        return FileUpload::make($field)
            ->image()
            ->disk(SiteMedia::diskName())
            ->visibility('public')
            ->directory(fn (FileUpload $component) => SiteMedia::directory((string) $component->evaluate($folder)))
            ->acceptedFileTypes($optimize ? config('media.images.accepted') : [...config('media.images.accepted'), 'image/x-icon', 'image/vnd.microsoft.icon'])
            ->maxSize((int) config('media.images.max_kb'))
            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file, FileUpload $component): string => SiteMedia::store(
                $file,
                (string) $component->evaluate($folder),
                $name === null ? null : (string) $component->evaluate($name),
                $optimize,
            )->path);
    }

    public static function attachments(RichEditor $editor, string|Closure $folder): RichEditor
    {
        return $editor
            ->fileAttachmentsDisk(SiteMedia::diskName())
            ->fileAttachmentsDirectory(fn (RichEditor $component) => SiteMedia::directory((string) $component->evaluate($folder)))
            ->fileAttachmentsVisibility('public')
            ->fileAttachmentsAcceptedFileTypes(config('media.images.accepted'))
            ->fileAttachmentsMaxSize((int) config('media.images.max_kb'))
            ->saveUploadedFileAttachmentUsing(fn (TemporaryUploadedFile $file, RichEditor $component): string => SiteMedia::store(
                $file,
                (string) $component->evaluate($folder),
            )->path);
    }
}
