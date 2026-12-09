<?php

declare(strict_types=1);

namespace Modules\Pages\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

/**
 * How a theme lays out a page (pages/page.blade.php reads $page->template).
 */
enum PageTemplate: string implements HasDescription, HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'page_template';

    case Default = 'default';
    case FullWidth = 'full_width';

    /** The text plus the site's contact details (Settings › Contact). */
    case Contact = 'contact';

    public function getDescription(): string
    {
        return $this->translated('description');
    }
}
