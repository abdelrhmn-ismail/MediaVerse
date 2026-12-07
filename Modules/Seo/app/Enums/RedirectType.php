<?php

declare(strict_types=1);

namespace Modules\Seo\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/** HTTP status a redirect answers with. */
enum RedirectType: int implements HasColor, HasDescription, HasLabel
{
    case Permanent = 301;
    case Temporary = 302;
    case Gone = 410;

    public function getLabel(): string
    {
        return match ($this) {
            self::Permanent => '301 Permanent',
            self::Temporary => '302 Temporary',
            self::Gone => '410 Gone',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Permanent => 'The page moved for good. Search engines move its ranking to the new URL.',
            self::Temporary => 'The page is elsewhere for a while. Search engines keep the old URL.',
            self::Gone => 'The page was removed on purpose. Search engines drop it faster than a 404.',
        };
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
