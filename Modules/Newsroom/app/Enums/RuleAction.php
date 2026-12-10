<?php

declare(strict_types=1);

namespace Modules\Newsroom\Enums;

use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

/** "Then" of a rule. */
enum RuleAction: string implements HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'rule_action';

    /** Post the article again to the site's channels (Settings › Distribution). */
    case Repost = 'repost';

    /** Send the owner a Telegram message. */
    case Telegram = 'telegram';

    /** Mark the article as featured. */
    case Feature = 'feature';

    /** Mark the article as breaking ("Developing"): channels and web push get it. */
    case Breaking = 'breaking';

    /** Write a refresh of the article (Content › Refreshes; uses the AI). */
    case Refresh = 'refresh';

    /** Put a new story of that category in today's plan. */
    case PlanStory = 'plan_story';

    /** Fits a trigger about articles, or one about categories. */
    public function fits(RuleTrigger $trigger): bool
    {
        return match ($this) {
            self::Telegram => true,
            self::PlanStory => $trigger->aboutCategories(),
            default => ! $trigger->aboutCategories(),
        };
    }
}
