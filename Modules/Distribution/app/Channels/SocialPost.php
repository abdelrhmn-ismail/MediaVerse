<?php

declare(strict_types=1);

namespace Modules\Distribution\Channels;

/**
 * What a channel needs to post one article: the text from the site's template (English), the
 * article's absolute URL, and the link card fields.
 */
final readonly class SocialPost
{
    public function __construct(
        public string $text,
        public string $url,
        public string $title,
        public string $description,
        public ?string $imageUrl = null,
    ) {
    }

    /** The text with the link at the end, unless the template already put it in. */
    public function textWithUrl(): string
    {
        return str_contains($this->text, $this->url) ? $this->text : trim($this->text."\n\n".$this->url);
    }
}
