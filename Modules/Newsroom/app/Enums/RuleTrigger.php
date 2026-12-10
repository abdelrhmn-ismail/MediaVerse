<?php

declare(strict_types=1);

namespace Modules\Newsroom\Enums;

use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

/** "When" of a rule. Each one is about an article, except a quiet category. */
enum RuleTrigger: string implements HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'rule_trigger';

    /** An article passed N views in the last hour. */
    case ViewsHour = 'views_hour';

    /** An article passed N views in the last 24 hours. */
    case ViewsDay = 'views_day';

    /** An article got N approved comments in the last 24 hours. */
    case Comments = 'comments';

    /** An article's Google clicks fell N% (last 14 days against the 14 before; Search Console). */
    case ClicksDrop = 'clicks_drop';

    /** An article was published in category X (or one of its sub-categories). */
    case PublishedIn = 'published_in';

    /** A category has had no new article for N days. */
    case QuietCategory = 'quiet_category';

    public function aboutCategories(): bool
    {
        return $this === self::QuietCategory;
    }

    public function needsCategory(): bool
    {
        return $this === self::PublishedIn;
    }

    /** @return array{min: int, max: int}|null the allowed threshold (null: none) */
    public function range(): ?array
    {
        return match ($this) {
            self::ViewsHour, self::ViewsDay => ['min' => 1, 'max' => 1000000],
            self::Comments => ['min' => 1, 'max' => 1000],
            self::ClicksDrop => ['min' => 10, 'max' => 95],
            self::QuietCategory => ['min' => 1, 'max' => 60],
            self::PublishedIn => null,
        };
    }
}
