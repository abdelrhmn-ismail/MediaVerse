<?php

declare(strict_types=1);

namespace Modules\Pages\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * How a theme lays out a page (pages/page.blade.php reads $page->template).
 */
enum PageTemplate: string implements HasDescription, HasLabel
{
    case Default = 'default';
    case FullWidth = 'full_width';

    /** The text plus the site's contact details (Settings › Contact). */
    case Contact = 'contact';

    public function getLabel(): string
    {
        return match ($this) {
            self::Default => 'Default',
            self::FullWidth => 'Full width',
            self::Contact => 'Contact',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Default => 'A narrow column of text, easy to read.',
            self::FullWidth => 'The text uses the full width of the page.',
            self::Contact => 'The text plus the contact email, phone, address and social links from the site settings.',
        };
    }
}
