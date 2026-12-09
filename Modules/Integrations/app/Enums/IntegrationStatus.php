<?php

declare(strict_types=1);

namespace Modules\Integrations\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

enum IntegrationStatus: string implements HasColor, HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'integration_status';

    case Connected = 'connected';
    case NotTested = 'not_tested';
    case Failing = 'failing';
    case NotSet = 'not_set';
    case Off = 'off';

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
