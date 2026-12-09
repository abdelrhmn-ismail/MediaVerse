<?php

declare(strict_types=1);

namespace Modules\Pages\Enums;

use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

enum MenuLocation: string implements HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'menu_location';

    /** The main menu under the site header; links can have one level of children. */
    case Header = 'header';

    /** The links in the site footer; one level only. */
    case Footer = 'footer';

    public function allowsChildren(): bool
    {
        return $this === self::Header;
    }
}
