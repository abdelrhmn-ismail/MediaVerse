<?php

declare(strict_types=1);

namespace Modules\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * A reader did something the site wants more of (signed up to the newsletter, posted a
 * comment). Dispatched by the module that owns the action; the Analytics module listens and
 * records it as a goal of the reader's visit. Neither module needs to know the other.
 */
final class GoalReached
{
    use Dispatchable;

    public const NEWSLETTER_SIGNUP = 'newsletter_signup';

    public const COMMENT = 'comment';

    /**
     * @param  string  $goal  one of the constants above
     * @param  string|null  $subjectType  morph class of the item the goal belongs to (e.g. the article commented on)
     */
    public function __construct(
        public readonly string $goal,
        public readonly ?string $subjectType = null,
        public readonly int|string|null $subjectId = null,
    ) {
    }
}
