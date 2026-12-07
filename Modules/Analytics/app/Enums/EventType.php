<?php

declare(strict_types=1);

namespace Modules\Analytics\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * What a row of analytics_events is. Everything except Search is a goal.
 */
enum EventType: string implements HasColor, HasLabel
{
    case Search = 'search';
    case NewsletterSignup = 'newsletter_signup';
    case Comment = 'comment';
    case OutboundClick = 'outbound_click';
    case ShareClick = 'share_click';

    /** @return list<self> */
    public static function goals(): array
    {
        return [self::NewsletterSignup, self::Comment, self::OutboundClick, self::ShareClick];
    }

    /** Goals the browser reports (the others are recorded on the server). */
    public function isClientGoal(): bool
    {
        return $this === self::OutboundClick || $this === self::ShareClick;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Search => 'Searches',
            self::NewsletterSignup => 'Newsletter sign-ups',
            self::Comment => 'Comments',
            self::OutboundClick => 'Outbound clicks',
            self::ShareClick => 'Share clicks',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Search => 'gray',
            self::NewsletterSignup => 'success',
            self::Comment => 'info',
            self::OutboundClick => 'warning',
            self::ShareClick => 'primary',
        };
    }
}
