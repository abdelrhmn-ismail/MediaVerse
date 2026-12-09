<?php

declare(strict_types=1);

namespace Modules\Integrations\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * The sections of the Integrations menu. Each one is a page; each service in it is a tab.
 */
enum IntegrationGroup: string implements HasLabel
{
    case Ai = 'ai';
    case Storage = 'storage';
    case Email = 'email';
    case ContentSources = 'content-sources';
    case MarketData = 'market-data';

    public function getLabel(): string
    {
        return match ($this) {
            self::Ai => 'AI providers',
            self::Storage => 'Storage',
            self::Email => 'Email',
            self::ContentSources => 'Content sources',
            self::MarketData => 'Market data',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Ai => 'The AI that writes for the newsroom. Free providers are tried in order; when one is used up the next takes over.',
            self::Storage => 'Where uploaded images and files are kept.',
            self::Email => 'How the platform sends email (newsletter, weekly reports, password resets).',
            self::ContentSources => 'Free photos and the feeds the newsroom reads to find the day\'s stories.',
            self::MarketData => 'Prices for the markets ticker and pages.',
        };
    }

    public function icon(): Heroicon
    {
        return match ($this) {
            self::Ai => Heroicon::OutlinedCpuChip,
            self::Storage => Heroicon::OutlinedCloud,
            self::Email => Heroicon::OutlinedEnvelope,
            self::ContentSources => Heroicon::OutlinedPhoto,
            self::MarketData => Heroicon::OutlinedChartBar,
        };
    }
}
