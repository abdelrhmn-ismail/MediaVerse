<?php

declare(strict_types=1);

namespace Modules\Core\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SiteStatus: string implements HasColor, HasLabel
{
    /** Public and indexed. */
    case Active = 'active';

    /** Being set up; hidden from the public. */
    case Draft = 'draft';

    /** Public visitors see a maintenance page. */
    case Maintenance = 'maintenance';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Draft => 'gray',
            self::Maintenance => 'warning',
        };
    }
}
