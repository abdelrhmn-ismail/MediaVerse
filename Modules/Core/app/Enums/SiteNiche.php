<?php

declare(strict_types=1);

namespace Modules\Core\Enums;

use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

enum SiteNiche: string implements HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'site_niche';

    case Business = 'business';
    case Gaming = 'gaming';
    case GeneralNews = 'news';

}
