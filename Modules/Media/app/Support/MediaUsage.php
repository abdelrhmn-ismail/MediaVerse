<?php

declare(strict_types=1);

namespace Modules\Media\Support;

/**
 * One place a library file is used: an article's featured image, an image in a page, a category image,
 * an author photo, an item's share image or a site setting (logo, default share image).
 */
final readonly class MediaUsage
{
    public const ARTICLE = 'article';

    public const PAGE = 'page';

    public const CATEGORY = 'category';

    public const TAG = 'tag';

    public const AUTHOR = 'author';

    public const SETTING = 'setting';

    /**
     * @param  string  $type  one of the constants above
     * @param  int|null  $id  the item's id (null for site settings)
     * @param  string  $label  e.g. the article title, or "branding.logo" for a setting
     * @param  string  $field  where in the item: featured_image, body, image, avatar, og_image, ...
     */
    public function __construct(
        public string $type,
        public ?int $id,
        public string $label,
        public string $field,
    ) {
    }

    /** "Article", "Category", ... */
    public function typeLabel(): string
    {
        return $this->type === self::SETTING ? 'Site setting' : ucfirst($this->type);
    }

    /** "featured image", "article text", "share image", ... */
    public function fieldLabel(): string
    {
        return match ($this->field) {
            'featured_image' => 'featured image',
            'body' => 'article text',
            'page_body' => 'page text',
            'image' => 'image',
            'avatar' => 'photo',
            'og_image' => 'share image',
            'twitter_image' => 'X (Twitter) image',
            default => str_replace(['.', '_'], [' › ', ' '], $this->field),
        };
    }
}
