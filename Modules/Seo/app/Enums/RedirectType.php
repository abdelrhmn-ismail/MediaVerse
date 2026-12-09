<?php

declare(strict_types=1);

namespace Modules\Seo\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

/** HTTP status a redirect answers with. */
enum RedirectType: int implements HasColor, HasDescription, HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'redirect_type';

    case Permanent = 301;
    case Temporary = 302;
    case Gone = 410;

    public function getDescription(): string
    {
        return $this->translated('description');
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Permanent => 'success',
            self::Temporary => 'warning',
            self::Gone => 'danger',
        };
    }

    public function hasTarget(): bool
    {
        return $this !== self::Gone;
    }
}
