<?php

declare(strict_types=1);

namespace Modules\Analytics\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Where a visit came from.
 */
enum SourceType: string implements HasColor, HasLabel
{
    case Direct = 'direct';
    case Search = 'search';
    case Social = 'social';
    case Referral = 'referral';
    case Email = 'email';
    case Campaign = 'campaign';
    case Ai = 'ai';
    case News = 'news';

    public function getLabel(): string
    {
        return match ($this) {
            self::Direct => 'Direct',
            self::Search => 'Search engines',
            self::Social => 'Social networks',
            self::Referral => 'Other websites',
            self::Email => 'Email / newsletter',
            self::Campaign => 'Campaigns & ads',
            self::Ai => 'AI assistants',
            self::News => 'Google News / Discover',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Direct => 'gray',
            self::Search => 'success',
            self::Social => 'info',
            self::Referral => 'warning',
            self::Email => 'primary',
            self::Campaign => 'danger',
            self::Ai => 'info',
            self::News => 'success',
        };
    }

    /** Hex color for charts. */
    public function chartColor(): string
    {
        return match ($this) {
            self::Direct => '#64748b',
            self::Search => '#16a34a',
            self::Social => '#0ea5e9',
            self::Referral => '#f59e0b',
            self::Email => '#6366f1',
            self::Campaign => '#e11d48',
            self::Ai => '#8b5cf6',
            self::News => '#0d9488',
        };
    }
}
