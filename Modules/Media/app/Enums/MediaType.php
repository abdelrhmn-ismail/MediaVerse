<?php

declare(strict_types=1);

namespace Modules\Media\Enums;

use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

/** What kind of file a library item is (read from its MIME type). */
enum MediaType: string implements HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'media_type';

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

}
