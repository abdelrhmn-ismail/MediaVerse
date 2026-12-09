<?php

declare(strict_types=1);

namespace Modules\Newsroom\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

/** What an event on the calendar is. */
enum EventKind: string implements HasColor, HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'event_kind';

    case Economic = 'economic';
    case CentralBank = 'central_bank';
    case Earnings = 'earnings';
    case Release = 'release';
    case Other = 'other';

    public function getColor(): string
    {
        return match ($this) {
            self::Economic => 'info',
            self::CentralBank => 'warning',
            self::Earnings => 'success',
            self::Release => 'primary',
            self::Other => 'gray',
        };
    }

    /**
     * Category slugs that fit this kind, best first (the first one the site has is used;
     * none: the writer picks).
     *
     * @return list<string>
     */
    public function categorySlugs(): array
    {
        return match ($this) {
            self::Economic => ['economy', 'inflation', 'jobs-gdp'],
            self::CentralBank => ['central-banks', 'economy'],
            self::Earnings => ['earnings', 'companies', 'stocks'],
            self::Release => ['releases', 'news'],
            self::Other => [],
        };
    }
}
