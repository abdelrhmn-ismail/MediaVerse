<?php

declare(strict_types=1);

namespace Modules\Core\Filament;

use Closure;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Modules\Core\Enums\MediaFolder;
use Modules\Core\Support\SiteMedia;

/**
 * Upload fields for admin forms. Every image field uses these, so every upload is saved by
 * SiteMedia: on the media disk (local or Cloudflare R2), in the site's folder, as WebP, with an
 * SEO file name.
 *
 *   MediaUpload::image('featured_image', MediaFolder::Articles, name: fn (Get $get) => $get('title'))
 *   MediaUpload::attachments(RichEditor::make('body'), MediaFolder::Articles)
 *
 * $folder must be a MediaFolder (or its name); articles and the library get /YYYY/MM by themselves.
 * $folder and $name may be closures; Filament injects $get, $record, ... into them.
 */
class MediaUpload
{
    public static function image(string $field, MediaFolder|string|Closure $folder, string|Closure|null $name = null, bool $optimize = true): FileUpload
    {
        return FileUpload::make($field)
            ->image()
            ->disk(SiteMedia::diskName())
            ->visibility('public')
            ->directory(fn (FileUpload $component) => SiteMedia::directory(self::folder($component, $folder)))
            ->acceptedFileTypes($optimize ? config('media.images.accepted') : [...config('media.images.accepted'), 'image/x-icon', 'image/vnd.microsoft.icon'])
            ->maxSize((int) config('media.images.max_kb'))
            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file, FileUpload $component): string => SiteMedia::store(
                $file,
                self::folder($component, $folder),
                $name === null ? null : (string) $component->evaluate($name),
                $optimize,
            )->path);
    }

    public static function attachments(RichEditor $editor, MediaFolder|string|Closure $folder): RichEditor
    {
        return $editor
            ->fileAttachmentsDisk(SiteMedia::diskName())
            ->fileAttachmentsDirectory(fn (RichEditor $component) => SiteMedia::directory(self::folder($component, $folder)))
            ->fileAttachmentsVisibility('public')
            ->fileAttachmentsAcceptedFileTypes(config('media.images.accepted'))
            ->fileAttachmentsMaxSize((int) config('media.images.max_kb'))
            ->saveUploadedFileAttachmentUsing(fn (TemporaryUploadedFile $file, RichEditor $component): string => SiteMedia::store(
                $file,
                self::folder($component, $folder),
            )->path);
    }

    protected static function folder(Field $component, MediaFolder|string|Closure $folder): MediaFolder
    {
        $value = $component->evaluate($folder);

        return MediaFolder::fromName($value instanceof MediaFolder ? $value : (string) $value);
    }
}
