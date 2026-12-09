<?php

declare(strict_types=1);

namespace Modules\Activity\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

enum ActivityAction: string implements HasColor, HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'activity_action';

    case Created = 'created';
    case Updated = 'updated';
    case Published = 'published';
    case Deleted = 'deleted';
    case Restored = 'restored';

    public function getColor(): string
    {
        return match ($this) {
            self::Created => 'success',
            self::Updated => 'info',
            self::Published => 'primary',
            self::Deleted => 'danger',
            self::Restored => 'warning',
        };
    }
}
