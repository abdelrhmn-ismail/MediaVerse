<?php

declare(strict_types=1);

namespace Modules\Core\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

enum SiteStatus: string implements HasColor, HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'site_status';

    /** Public and indexed. */
    case Active = 'active';

    /** Being set up; hidden from the public. */
    case Draft = 'draft';

    /** Public visitors see a maintenance page. */
    case Maintenance = 'maintenance';

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Draft => 'gray',
            self::Maintenance => 'warning',
        };
    }
}
