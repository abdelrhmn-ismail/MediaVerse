<?php

declare(strict_types=1);

namespace Modules\Newsroom\Enums;

use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

/**
 * The kinds of article the newsroom writes. Each has its own length (words), set per site in
 * Settings › Newsroom; these are the defaults. No hard rule from ad networks: they reject thin,
 * copied or padded content, not long articles, so the length follows the story.
 */
enum ArticleType: string implements HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'article_type';

    case News = 'news';
    case Analysis = 'analysis';
    case Explainer = 'explainer';
    case Guide = 'guide';

    /** Never shorter than this, whatever the settings say (thin content). */
    public const FLOOR = 600;

    /** Never longer than this (padding). */
    public const CEILING = 2500;

    /** @return array{min: int, max: int} */
    public function defaultLength(): array
    {
        return match ($this) {
            self::News => ['min' => 600, 'max' => 900],
            self::Analysis => ['min' => 1000, 'max' => 1500],
            self::Explainer => ['min' => 1200, 'max' => 1800],
            self::Guide => ['min' => 1500, 'max' => 2500],
        };
    }

    public function purpose(): string
    {
        return $this->translated('purpose');
    }

    /** For AI prompts: always English, whatever the admin's language. */
    public function englishPurpose(): string
    {
        return $this->translated('purpose', 'en');
    }
}
