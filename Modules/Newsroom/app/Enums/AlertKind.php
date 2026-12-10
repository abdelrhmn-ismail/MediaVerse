<?php

declare(strict_types=1);

namespace Modules\Newsroom\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

/** Kinds of smart alerts about unusual numbers (AlertService). */
enum AlertKind: string implements HasColor, HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'alert_kind';

    /** Many more visits than on the same weekday at this hour. */
    case VisitsUp = 'visits_up';

    /** Far fewer visits than on the same weekday at this hour. */
    case VisitsDown = 'visits_down';

    /** A site or network that never sent visitors before sends many today. */
    case NewSource = 'new_source';

    /** One article gets many views in the last hour. */
    case TakingOff = 'taking_off';

    /** Google impressions of the last 7 days fell against the 7 before. */
    case ImpressionsDown = 'impressions_down';

    /** Many of today's AI articles were held back by the fact check. */
    case FactCheckSpike = 'fact_check_spike';

    public function getColor(): string
    {
        return match ($this) {
            self::VisitsUp, self::NewSource, self::TakingOff => 'success',
            self::VisitsDown, self::ImpressionsDown, self::FactCheckSpike => 'danger',
        };
    }

    /** Good news (an opportunity) or a problem. */
    public function isGood(): bool
    {
        return $this->getColor() === 'success';
    }

    /** Hours before the same alert (same kind and subject) may go out again. */
    public function quietHours(): int
    {
        return match ($this) {
            self::VisitsUp, self::VisitsDown => 6,
            self::TakingOff, self::NewSource, self::ImpressionsDown => 24 * 3,
            self::FactCheckSpike => 12,
        };
    }
}
