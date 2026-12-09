<?php

declare(strict_types=1);

namespace Modules\Integrations\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum IntegrationStatus: string implements HasColor, HasLabel
{
    case Connected = 'connected';
    case NotTested = 'not_tested';
    case Failing = 'failing';
    case NotSet = 'not_set';
    case Off = 'off';

    public function getLabel(): string
    {
        return match ($this) {
            self::Connected => 'Connected',
            self::NotTested => 'Not tested',
            self::Failing => 'Failing',
            self::NotSet => 'Not set',
            self::Off => 'Off',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Connected => 'success',
            self::NotTested => 'warning',
            self::Failing => 'danger',
            self::NotSet, self::Off => 'gray',
        };
    }

    /** Plain CSS colour for the HTML tables. */
    public function hex(): string
    {
        return match ($this) {
            self::Connected => '#16a34a',
            self::NotTested => '#d97706',
            self::Failing => '#dc2626',
            self::NotSet, self::Off => '#9ca3af',
        };
    }
}
