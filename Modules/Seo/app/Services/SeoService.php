<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use Illuminate\Database\Eloquent\Model;
use Modules\Seo\Models\SeoMeta;
use Modules\Seo\Repositories\Contracts\SeoMetaRepositoryInterface;

/**
 * Saves and reads the SEO data of content items.
 */
class SeoService
{
    /** Columns an editor may set. */
    public const FIELDS = [
        'meta_title', 'meta_description', 'focus_keyword', 'secondary_keywords', 'canonical_url', 'breadcrumb_title',
        'robots_index', 'robots_follow', 'robots_noarchive', 'robots_nosnippet', 'robots_noimageindex',
        'robots_max_snippet', 'robots_max_image_preview',
        'og_title', 'og_description', 'og_image', 'og_type',
        'twitter_card', 'twitter_title', 'twitter_description', 'twitter_image',
        'schema_type', 'schema_custom', 'news_keywords', 'sitemap_exclude', 'sitemap_priority', 'sitemap_changefreq',
    ];

    public function __construct(
        protected SeoMetaRepositoryInterface $seo,
    ) {
    }

    /**
     * Save SEO form data for a model. Empty strings become null (= use the default).
     */
    public function saveFor(Model $seoable, ?array $data): ?SeoMeta
    {
        if ($data === null) {
            return null;
        }

        $attributes = collect($data)
            ->only(self::FIELDS)
            ->map(fn ($value) => $value === '' || $value === [] ? null : $value)
            ->map(fn ($value) => $value instanceof \BackedEnum ? $value->value : $value)
            ->all();

        foreach (['robots_noarchive', 'robots_nosnippet', 'robots_noimageindex', 'sitemap_exclude'] as $flag) {
            $attributes[$flag] = (bool) ($attributes[$flag] ?? false);
        }

        if (is_string($attributes['schema_custom'] ?? null)) {
            $attributes['schema_custom'] = json_decode($attributes['schema_custom'], true);
        }

        return $this->seo->saveFor($seoable, $attributes);
    }

    /**
     * SEO data as form state.
     */
    public function formStateFor(Model $seoable): array
    {
        $seo = $this->seo->findFor($seoable);

        if ($seo === null) {
            return [];
        }

        $state = $seo->only(self::FIELDS);

        if (is_array($state['schema_custom'] ?? null)) {
            $state['schema_custom'] = json_encode($state['schema_custom'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }

        return $state;
    }
}
