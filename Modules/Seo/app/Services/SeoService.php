<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use Illuminate\Database\Eloquent\Model;
use Modules\Core\Support\SiteMedia;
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
        protected SeoAnalyzer $analyzer,
    ) {
    }

    /**
     * Save SEO form data for a model. Empty strings become null (= use the default).
     * Content with a body (articles) also gets its SEO score refreshed, even without SEO data.
     */
    public function saveFor(Model $seoable, ?array $data): ?SeoMeta
    {
        if ($data === null) {
            return $this->isScoreable($seoable) ? $this->rescore($seoable) : null;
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

        if ($this->isScoreable($seoable)) {
            $attributes = array_merge($attributes, $this->score($seoable, $attributes));
        }

        $imagesBefore = $this->imagesFor($seoable);
        $seo = $this->seo->saveFor($seoable, $attributes);

        // A replaced or removed share image is deleted when nothing else uses it.
        SiteMedia::release(...array_diff($imagesBefore, [$seo->og_image, $seo->twitter_image]));

        return $seo;
    }

    /**
     * The share images (Open Graph, X) of an item, e.g. to free them when the item is deleted.
     *
     * @return list<string>
     */
    public function imagesFor(Model $seoable): array
    {
        $seo = $seoable->exists ? $this->seo->findFor($seoable) : null;

        return array_values(array_filter([$seo?->og_image, $seo?->twitter_image], 'filled'));
    }

    /**
     * Recompute and store the SEO score of one item from its current SEO data.
     */
    public function rescore(Model $seoable): SeoMeta
    {
        $current = $this->seo->findFor($seoable)?->only(self::FIELDS) ?? [];

        return $this->seo->saveFor($seoable, $this->score($seoable, $current));
    }

    /**
     * Score every article of the current site. Returns how many were scored.
     */
    public function rescoreAll(): int
    {
        $count = 0;

        foreach ($this->seo->scoreableItems() as $item) {
            $this->rescore($item);
            $count++;
        }

        return $count;
    }

    /**
     * Numbers for the SEO health report of the current site.
     *
     * @return array{articles: int, average: ?int, poor: int, missing_description: int, missing_keyword: int, missing_alt: int, duplicate_titles: int, thin: int}
     */
    public function healthSummary(): array
    {
        return $this->seo->healthSummary(SeoAnalyzer::MIN_WORDS, 50);
    }

    /**
     * Stored issues are saved in English: they are data, read by reports and the SEO health page.
     *
     * @param  array<string, mixed>  $seo
     * @return array{seo_score: int, seo_issues: list<string>}
     */
    protected function score(Model $seoable, array $seo): array
    {
        $result = $this->analyzer->analyze([
            'title' => $seoable->getAttribute('title'),
            'meta_title' => $seo['meta_title'] ?? null,
            'meta_description' => $seo['meta_description'] ?? null,
            'excerpt' => $seoable->getAttribute('excerpt'),
            'slug' => $seoable->getAttribute('slug'),
            'focus_keyword' => $seo['focus_keyword'] ?? null,
            'body' => method_exists($seoable, 'bodyHtml') ? $seoable->bodyHtml() : (string) $seoable->getAttribute('body'),
            'image' => $seoable->getAttribute('featured_image') ?: $seoable->getAttribute('featured_image_url'),
            'image_alt' => $seoable->getAttribute('featured_image_alt'),
        ], 'en');

        return [
            'seo_score' => $result['score'],
            'seo_issues' => collect($result['checks'])->where('status', '!=', 'good')->pluck('label')->values()->all(),
        ];
    }

    /** Only content with a body (articles) is scored. */
    protected function isScoreable(Model $seoable): bool
    {
        return array_key_exists('body', $seoable->getAttributes()) || in_array('body', $seoable->getFillable(), true);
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
