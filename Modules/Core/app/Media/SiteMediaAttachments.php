<?php

declare(strict_types=1);

namespace Modules\Core\Media;

use Filament\Forms\Components\RichEditor\FileAttachmentProviders\Contracts\FileAttachmentProvider;
use Filament\Forms\Components\RichEditor\RichContentAttribute;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use LogicException;
use Modules\Core\Support\SiteMedia;

/**
 * Used when rendering editor text (RichContent): the URL of an image in the text is
 * SiteMedia::url() of its stored path (the editor's data-id). Filament's default would ask the disk
 * whether each file exists (one request per image on R2) and use the app's default disk.
 *
 * Uploads in the editor do not use this class: they go through MediaUpload::attachments().
 */
class SiteMediaAttachments implements FileAttachmentProvider
{
    public function attribute(RichContentAttribute $attribute): static
    {
        return $this;
    }

    public function getFileAttachmentUrl(mixed $file): ?string
    {
        return is_string($file) ? SiteMedia::url($file) : null;
    }

    public function saveUploadedFileAttachment(TemporaryUploadedFile $file): mixed
    {
        throw new LogicException('Editor uploads are saved by MediaUpload::attachments(), not while rendering.');
    }

    public function getDefaultFileAttachmentVisibility(): ?string
    {
        return 'public';
    }

    public function isExistingRecordRequiredToSaveNewFileAttachments(): bool
    {
        return false;
    }

    public function cleanUpFileAttachments(array $exceptIds): void
    {
    }
}
