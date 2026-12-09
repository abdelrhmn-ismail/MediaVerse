<?php

declare(strict_types=1);

namespace Modules\Integrations\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;
use Modules\Core\Enums\Concerns\TranslatedEnum;

/**
 * The sections of the Integrations menu. Each one is a page; each service in it is a tab.
 */
enum IntegrationGroup: string implements HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'integration_group';

    case Ai = 'ai';
    case Storage = 'storage';
    case Email = 'email';
    case ContentSources = 'content-sources';
    case MarketData = 'market-data';
    case Seo = 'seo';
    case Channels = 'channels';

    public function description(): string
    {
        return $this->translated('description');
    }

    public function icon(): Heroicon
    {
        return match ($this) {
            self::Ai => Heroicon::OutlinedCpuChip,
            self::Storage => Heroicon::OutlinedCloud,
            self::Email => Heroicon::OutlinedEnvelope,
            self::ContentSources => Heroicon::OutlinedPhoto,
            self::MarketData => Heroicon::OutlinedChartBar,
            self::Seo => Heroicon::OutlinedMagnifyingGlass,
            self::Channels => Heroicon::OutlinedPaperAirplane,
        };
    }
}
