<?php

declare(strict_types=1);

namespace Modules\Newsroom\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

/** What happened to a refresh of an old article. */
enum RefreshStatus: string implements HasColor, HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'refresh_status';

    /** Written and waiting for an editor (Content › Refreshes). */
    case Pending = 'pending';

    /** The article now has the new text. */
    case Applied = 'applied';

    /** An editor did not want it. */
    case Dismissed = 'dismissed';

    /** The AI found nothing worth changing (or the article is a dated news report). */
    case Skipped = 'skipped';

    /** No fresh sources, or the AI failed. */
    case Failed = 'failed';

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Applied => 'success',
            self::Dismissed, self::Skipped => 'gray',
            self::Failed => 'danger',
        };
    }
}
