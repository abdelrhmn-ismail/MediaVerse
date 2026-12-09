<?php

declare(strict_types=1);

namespace Modules\Core\Enums\Concerns;

/**
 * Labels of an enum shown in the admin, from resources/lang/{locale}/enums.php:
 * enums.{self::LANG}.label.{value} (and other parts such as "description").
 * englishLabel() is for text that must stay English whatever the admin's language (AI prompts).
 */
trait TranslatedEnum
{
    public function getLabel(): string
    {
        return $this->translated('label');
    }

    public function englishLabel(): string
    {
        return $this->translated('label', 'en');
    }

    protected function translated(string $part, ?string $locale = null): string
    {
        return (string) __('enums.'.self::LANG.'.'.$part.'.'.$this->value, [], $locale);
    }
}
