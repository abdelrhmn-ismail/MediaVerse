<?php

declare(strict_types=1);

namespace Modules\Pages\Enums;

use Filament\Support\Contracts\HasLabel;

enum MenuLocation: string implements HasLabel
{
    /** The main menu under the site header; links can have one level of children. */
    case Header = 'header';

    /** The links in the site footer; one level only. */
    case Footer = 'footer';

    public function getLabel(): string
    {
        return match ($this) {
            self::Header => 'Header menu',
            self::Footer => 'Footer menu',
        };
    }

    public function allowsChildren(): bool
    {
        return $this === self::Header;
    }
}
