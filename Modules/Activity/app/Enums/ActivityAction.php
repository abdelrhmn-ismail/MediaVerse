<?php

declare(strict_types=1);

namespace Modules\Activity\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ActivityAction: string implements HasColor, HasLabel
{
    case Created = 'created';
    case Updated = 'updated';
    case Published = 'published';
    case Deleted = 'deleted';
    case Restored = 'restored';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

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
