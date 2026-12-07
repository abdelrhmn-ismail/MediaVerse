<?php

declare(strict_types=1);

namespace Modules\Media\Enums;

use Filament\Support\Contracts\HasLabel;

/** What kind of file a library item is (read from its MIME type). */
enum MediaType: string implements HasLabel
{
    case Image = 'image';
    case Video = 'video';
    case Other = 'other';

    public static function fromMime(string $mime): self
    {
        return match (true) {
            str_starts_with($mime, 'image/') => self::Image,
            str_starts_with($mime, 'video/') => self::Video,
            default => self::Other,
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Image => 'Images',
            self::Video => 'Videos',
            self::Other => 'Other files',
        };
    }
}
