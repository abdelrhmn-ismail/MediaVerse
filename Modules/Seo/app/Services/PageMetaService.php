<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Models\Tag;
use Modules\Authors\Models\Author;
use Modules\Core\Themes\ThemeManager;
use Modules\Pages\Models\Page;
use Modules\Seo\Models\SeoMeta;
use Modules\Sites\Services\SiteSettingsService;

/**
 * Builds the $meta array every theme page prints with <x-theme::seo-meta />:
 * the item's own SEO fields first, then the site's SEO defaults. Also carries the page's
 * JSON-LD nodes ('schema') and the RSS feed to link to ('feed').
 *
 * Index rules (SEO tools › Indexing) turn listing pages to "noindex" (links still followed):
 * tag pages with too few articles, author pages, pages 2+ of listings, and search results (always).
 */
class PageMetaService
{
    public function __construct(
        protected SiteSettingsService $settings,
        protected StructuredDataService $schema,
    ) {
    }

    /** @return array<string, mixed> */
    public function home(): array
    {
        $seo = $this->settings->get('seo', []);
        $site = (string) tenant('name');
        $tagline = trim((string) $this->settings->get('branding.tagline'));

        return $this->make(
            title: ($seo['home_title'] ?? null) ?: ($tagline !== '' ? "{$site} – {$tagline}" : "{$site} – Latest news and analysis"),
            description: ($seo['home_description'] ?? null) ?: ($tagline !== '' ? $tagline : "The latest news, analysis and updates from {$site}, as they happen."),
            canonical: url('/'),
            applyTemplate: false,
        ) + ['schema' => $this->schema->home(), 'feed' => url('/feed')];
    }

    /** @return array<string, mixed> */
    public function article(Article $article): array
    {
        $seo = $article->seo;

        return $this->make(
            title: $seo?->meta_title ?: $article->title,
            description: $seo?->meta_description ?: ($article->excerpt ?: Str::limit(strip_tags($article->bodyHtml()), 160)),
            canonical: $seo?->canonical_url ?: url($article->url()),
            image: $seo?->og_image ?: ($article->featured_image ?: $article->featured_image_url),
            seo: $seo,
            type: 'article',
            category: $article->category->name,
        ) + [
            'published_time' => $article->published_at?->toIso8601String(),
            'modified_time' => $article->updated_at?->toIso8601String(),
            'author' => $article->author?->name,
            'section' => $article->category->name,
            'tags' => $article->tags->pluck('name')->all(),
            'schema' => $this->schema->article($article),
            'feed' => url('/feed'),
        ];
    }

    /** @return array<string, mixed> */
    public function category(Category $category, int $page = 1): array
    {
        return $this->listing($category, $category->name, $category->description, $category->url(), $page, $category->image)
            + ['schema' => $this->schema->category($category), 'feed' => url('/feed/'.$category->path())];
    }

    /**
     * @param  int|null  $articleCount  live articles with the tag; a thin tag page (fewer than the
     *                                  "noindex_tags_below" index rule) is kept out of search results
     * @return array<string, mixed>
     */
    public function tag(Tag $tag, int $page = 1, ?int $articleCount = null): array
    {
        $minimum = (int) $this->settings->get('indexing.noindex_tags_below', 0);
        $thin = $articleCount !== null && $articleCount < $minimum;

        return $this->listing($tag, $tag->name, $tag->description ?: "Latest articles about {$tag->name}.", $tag->url(), $page, noindex: $thin)
            + ['schema' => $this->schema->basic(), 'feed' => url('/feed')];
    }

    /**
     * A topic hub page (/topic/{slug}).
     *
     * @return array<string, mixed>
     */
    public function topic(\Modules\Seo\Models\Topic $topic, int $page, bool $indexable): array
    {
        $title = $topic->name.': latest news and analysis';
        $description = $topic->intro !== null ? Str::limit(trim(strip_tags($topic->intro)), 160) : "The latest {$topic->name} news, analysis and updates from ".tenant('name').'.';

        $meta = $this->make(
            title: $page > 1 ? "{$title} – Page {$page}" : $title,
            description: $description,
            canonical: url($topic->url()).($page > 1 ? "?page={$page}" : ''),
        );
        $meta['schema'] = $this->schema->basic();
        $meta['feed'] = url('/feed');

        if (! $indexable || ($page > 1 && $this->settings->get('indexing.noindex_paginated', false))) {
            $meta['robots'] = $this->noindex($meta['robots']);
        }

        return $meta;
    }

    /** @return array<string, mixed> */
    public function author(Author $author, int $page = 1): array
    {
        $noindex = (bool) $this->settings->get('indexing.noindex_authors', false);

        return $this->listing($author, $author->name, $author->bio ? Str::limit(strip_tags($author->bio), 160) : null, $author->url(), $page, $author->avatar, 'profile', $noindex)
            + ['schema' => $this->schema->author($author), 'feed' => url('/feed')];
    }

    /** @return array<string, mixed> */
    public function search(string $query): array
    {
        $meta = $this->make(title: $query === '' ? 'Search' : "Search results for “{$query}”", description: 'Search every article published on '.tenant('name').'.', canonical: url('/search'));
        $meta['robots'] = 'noindex, follow';
        $meta['schema'] = $this->schema->basic();
        $meta['feed'] = url('/feed');

        return $meta;
    }

    /**
     * The market prices page (/markets, Markets module).
     *
     * @return array<string, mixed>
     */
    public function markets(): array
    {
        return $this->page(
            'Markets',
            'Stock indices, shares, currencies, commodities and crypto prices on '.tenant('name').'.',
            '/markets',
        );
    }

    /**
     * A static page written in the admin (About, Contact, ...): its own SEO fields, then the site defaults.
     *
     * @return array<string, mixed>
     */
    public function sitePage(Page $page): array
    {
        $seo = $page->seo;

        return $this->make(
            title: $seo?->meta_title ?: $page->title,
            description: $seo?->meta_description ?: (Str::limit(trim(strip_tags($page->bodyHtml())), 160) ?: null),
            canonical: $seo?->canonical_url ?: url($page->url()),
            image: $seo?->og_image,
            seo: $seo,
        ) + [
            'modified_time' => $page->updated_at?->toIso8601String(),
            'schema' => $this->schema->webPage($page),
            'feed' => url('/feed'),
        ];
    }

    /**
     * A plain site page that is not content (e.g. the newsletter sign-up).
     *
     * @return array<string, mixed>
     */
    public function page(string $title, ?string $description, string $path, bool $indexable = true): array
    {
        $meta = $this->make(title: $title, description: $description, canonical: url($path));
        $meta['schema'] = $this->schema->basic();
        $meta['feed'] = url('/feed');

        if (! $indexable) {
            $meta['robots'] = 'noindex, follow';
        }

        return $meta;
    }

    /** @return array<string, mixed> */
    protected function listing(Model $item, string $name, ?string $description, string $path, int $page, ?string $image = null, string $type = 'website', bool $noindex = false): array
    {
        /** @var SeoMeta|null $seo */
        $seo = $item->getRelationValue('seo');
        $title = $seo?->meta_title ?: $name;

        $meta = $this->make(
            title: $page > 1 ? "{$title} – Page {$page}" : $title,
            description: $seo?->meta_description ?: ($description ?: "The latest {$name} news, analysis and updates from ".tenant('name').', as they happen.'),
            canonical: $seo?->canonical_url ?: url($path).($page > 1 ? "?page={$page}" : ''),
            image: $seo?->og_image ?: $image,
            seo: $seo,
            type: $type,
        );

        if ($noindex || ($page > 1 && $this->settings->get('indexing.noindex_paginated', false))) {
            $meta['robots'] = $this->noindex($meta['robots']);
        }

        return $meta;
    }

    /** "index, follow, ..." becomes "noindex, follow, ...": out of search results, links still followed. */
    protected function noindex(string $robots): string
    {
        return (string) preg_replace('/^index\b/', 'noindex', $robots);
    }

    /** @return array<string, mixed> */
    protected function make(string $title, ?string $description, string $canonical, ?string $image = null, ?SeoMeta $seo = null, string $type = 'website', ?string $category = null, bool $applyTemplate = true): array
    {
        $defaults = $this->settings->get('seo', []);
        $fullTitle = $applyTemplate ? $this->applyTemplate($title, $category) : $title;
        $image = ThemeManager::mediaUrl($this->shareImage($image, $defaults));
        $description = $description !== null ? Str::limit(trim($description), 300, '') : null;

        return [
            'title' => $fullTitle,
            'description' => $description,
            'canonical' => $canonical,
            'image' => $image !== null ? url($image) : null,
            'image_alt' => $image !== null ? $title : null,
            'type' => $seo?->og_type ?: $type,
            'robots' => $this->robots($seo, $defaults),
            'site_name' => (string) tenant('name'),
            'og_title' => $seo?->og_title ?: $title,
            'og_description' => $seo?->og_description ?: $description,
            'twitter_card' => $seo?->twitter_card ?: 'summary_large_image',
            'twitter_title' => $seo?->twitter_title ?: ($seo?->og_title ?: $title),
            'twitter_description' => $seo?->twitter_description ?: ($seo?->og_description ?: $description),
            'twitter_image' => $seo?->twitter_image ? url((string) ThemeManager::mediaUrl($seo->twitter_image)) : ($image !== null ? url($image) : null),
            'twitter_site' => filled($defaults['twitter_site'] ?? null) ? '@'.ltrim((string) $defaults['twitter_site'], '@') : null,
        ];
    }

    /**
     * The image for link previews: the item's own, then the site's default share image, then its logo.
     * SVG is skipped: Google, Facebook and X do not show SVG previews.
     */
    protected function shareImage(?string $image, array $defaults): ?string
    {
        foreach ([$image, $defaults['default_og_image'] ?? null, $this->settings->get('branding.logo')] as $candidate) {
            if (filled($candidate) && ! str_ends_with(strtolower((string) parse_url((string) $candidate, PHP_URL_PATH)), '.svg')) {
                return (string) $candidate;
            }
        }

        return null;
    }

    protected function applyTemplate(string $title, ?string $category): string
    {
        $template = (string) $this->settings->get('seo.title_template', '%title% %separator% %site%');

        return trim(strtr($template, [
            '%title%' => $title,
            '%site%' => (string) tenant('name'),
            '%separator%' => (string) $this->settings->get('seo.separator', '|'),
            '%category%' => (string) $category,
        ]));
    }

    /** @param  array<string, mixed>  $defaults */
    protected function robots(?SeoMeta $seo, array $defaults): string
    {
        $index = ($defaults['index'] ?? true) && ($seo?->robots_index ?? true);
        $follow = ($defaults['follow'] ?? true) && ($seo?->robots_follow ?? true);

        $parts = [$index ? 'index' : 'noindex', $follow ? 'follow' : 'nofollow'];

        foreach (['noarchive', 'nosnippet', 'noimageindex'] as $flag) {
            if ($seo?->{"robots_{$flag}"}) {
                $parts[] = $flag;
            }
        }

        if ($seo?->robots_max_snippet !== null) {
            $parts[] = "max-snippet:{$seo->robots_max_snippet}";
        }

        $parts[] = 'max-image-preview:'.($seo?->robots_max_image_preview ?: ($defaults['max_image_preview'] ?? 'large'));

        return implode(', ', $parts);
    }
}
