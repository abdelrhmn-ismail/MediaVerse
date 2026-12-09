<?php

declare(strict_types=1);

namespace Modules\Distribution\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

/**
 * Where a site's new articles go. X is left out: its API is paid.
 */
enum Channel: string implements HasColor, HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'distribution_channel';

    case Telegram = 'telegram';
    case Bluesky = 'bluesky';
    case Facebook = 'facebook';
    case Push = 'push';

    public function getColor(): string
    {
        return match ($this) {
            self::Telegram => 'info',
            self::Bluesky => 'primary',
            self::Facebook => 'gray',
            self::Push => 'danger',
        };
    }

    /** Web push goes out for "Developing" (breaking) articles only. */
    public function breakingOnly(): bool
    {
        return $this === self::Push;
    }
}
