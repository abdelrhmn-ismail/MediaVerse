<?php

declare(strict_types=1);

namespace Modules\Newsroom\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

enum HeadlineTestStatus: string implements HasColor, HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'headline_test_status';

    case Running = 'running';

    /** Decided: the winner is the article's headline now. */
    case Done = 'done';

    /** Stopped by an editor (or the headline was edited by hand): the original headline is back. */
    case Stopped = 'stopped';

    public function getColor(): string
    {
        return match ($this) {
            self::Running => 'warning',
            self::Done => 'success',
            self::Stopped => 'gray',
        };
    }
}
