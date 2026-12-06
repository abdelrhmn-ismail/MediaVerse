<?php

declare(strict_types=1);

namespace Modules\Core\Media;

/** A file saved by SiteMedia: where it is and what it is. */
final readonly class StoredFile
{
    public function __construct(
        public string $path,
        public string $mime,
        public int $size,
        public ?int $width = null,
        public ?int $height = null,
    ) {
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }
}
