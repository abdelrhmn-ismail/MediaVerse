<?php

declare(strict_types=1);

namespace Modules\Newsroom\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

/** What happened to an AI fix of an article's SEO problems. */
enum SeoFixStatus: string implements HasColor, HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'seo_fix_status';

    /** Written and waiting for an editor (SEO tools › SEO fixes). */
    case Pending = 'pending';

    case Applied = 'applied';

    case Dismissed = 'dismissed';

    /** The AI gave no usable fix. */
    case Failed = 'failed';

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Applied => 'success',
            self::Dismissed => 'gray',
            self::Failed => 'danger',
        };
    }
}
