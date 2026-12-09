<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use Illuminate\Support\Str;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Authors\Models\Author;
use Modules\Core\Themes\ThemeManager;
use Modules\Pages\Models\Page;
use Modules\Seo\Enums\SchemaType;
use Modules\Sites\Services\SiteSettingsService;

/**
 * schema.org JSON-LD nodes for a page. The seo-meta component prints them as one @graph.
 * Every page carries the publisher (Organization); the home page adds WebSite with
 * a search box, articles add the article and its breadcrumb, categories their breadcrumb.
 */
class StructuredDataService
{
    /** Types that need fields we do not collect (steps, questions): printed as a plain Article. */
    protected const PLAIN_ARTICLE_TYPES = [SchemaType::HowTo, SchemaType::FAQPage];

    public function __construct(protected SiteSettingsService $settings)
    {
    }

    /** @return list<array<string, mixed>> */
    public function home(): array
    {
        return [$this->organization(), [
            '@type' => 'WebSite',
            '@id' => url('/#website'),
            'url' => url('/'),
            'name' => (string) tenant('name'),
            'inLanguage' => 'en',
            'publisher' => ['@id' => $this->organizationId()],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => url('/search').'?q={search_term_string}'],
                'query-input' => 'required name=search_term_string',
            ],
        ]];
    }

    /** @return list<array<string, mixed>> */
    public function article(Article $article): array
    {
        $url = url($article->url());
        $seo = $article->seo;
        $type = SchemaType::tryFrom((string) $seo?->schema_type) ?? SchemaType::NewsArticle;
        $image = $article->imageUrl();

        $node = array_filter([
            '@type' => in_array($type, self::PLAIN_ARTICLE_TYPES, true) ? 'Article' : $type->value,
            '@id' => $url.'#article',
            'headline' => Str::limit($article->title, 110, ''),
            'description' => $article->excerpt,
            'image' => $image !== null ? [url($image)] : null,
            'datePublished' => $article->published_at?->toIso8601String(),
            'dateModified' => ($article->updated_at ?? $article->published_at)?->toIso8601String(),
            'author' => $article->author !== null
                ? [['@type' => 'Person', 'name' => $article->author->name, 'url' => url($article->author->url())]]
                : [['@id' => $this->organizationId()]],
            'publisher' => ['@id' => $this->organizationId()],
            'mainEntityOfPage' => $url,
            'articleSection' => $article->category->name,
            'keywords' => $article->tags->pluck('name')->implode(', ') ?: null,
            'inLanguage' => 'en',
            'isAccessibleForFree' => true,
        ], fn (mixed $value): bool => $value !== null);

        // A "Developing" article with updates is a live blog: each "Updated {time}: ..." note is one update.
        $updates = $article->is_breaking && $type === SchemaType::NewsArticle ? $this->liveUpdates($article) : [];

        if ($updates !== []) {
            $node['@type'] = 'LiveBlogPosting';
            $node['coverageStartTime'] = $article->published_at?->toIso8601String();
            $node['liveBlogUpdate'] = $updates;
        }

        // Extra fields an editor added in the SEO tab win.
        if (is_array($seo?->schema_custom) && ! array_is_list($seo->schema_custom)) {
            $node = array_replace($node, $seo->schema_custom);
        }

        $crumbs = $this->categoryCrumbs($article->category);
        $crumbs[] = [$seo?->breadcrumb_title ?: $article->title, $url];

        return [$this->organization(), $node, $this->breadcrumb($crumbs)];
    }

    /**
     * The "Updated {F j, Y, H:i} UTC: ..." notes the newsroom puts at the top of an article, newest first.
     *
     * @return list<array<string, mixed>>
     */
    protected function liveUpdates(Article $article): array
    {
        preg_match_all('#<strong>Updated ([^<:]+?\d{2}:\d{2}) UTC:</strong>\s*([^<]+)#', $article->bodyHtml(), $matches, PREG_SET_ORDER);
        $updates = [];

        foreach ($matches as [, $time, $text]) {
            try {
                $at = \Carbon\CarbonImmutable::createFromFormat('F j, Y, H:i', trim($time), 'UTC');
            } catch (\Throwable) {
                $at = null;
            }

            if (! $at instanceof \Carbon\CarbonImmutable) {
                continue;
            }

            $updates[] = [
                '@type' => 'BlogPosting',
                'headline' => Str::limit(trim(html_entity_decode($text, ENT_QUOTES | ENT_HTML5)), 110, ''),
                'datePublished' => $at->toIso8601String(),
            ];
        }

        return $updates;
    }

    /** @return list<array<string, mixed>> */
    public function category(Category $category): array
    {
        return [$this->organization(), $this->breadcrumb($this->categoryCrumbs($category))];
    }

    /** @return list<array<string, mixed>> */
    public function author(Author $author): array
    {
        $avatar = $author->avatarUrl();

        return [$this->organization(), [
            '@type' => 'ProfilePage',
            'url' => url($author->url()),
            'mainEntity' => array_filter([
                '@type' => 'Person',
                'name' => $author->name,
                'jobTitle' => $author->job_title,
                'image' => $avatar !== null ? url($avatar) : null,
                'url' => url($author->url()),
                'sameAs' => array_values(array_filter((array) $author->social)) ?: null,
                'worksFor' => ['@id' => $this->organizationId()],
            ]),
        ]];
    }

    /**
     * A static page: WebPage (AboutPage / ContactPage for those slugs) and its breadcrumb.
     *
     * @return list<array<string, mixed>>
     */
    public function webPage(Page $page): array
    {
        $url = url($page->url());
        $seo = $page->seo;

        $node = array_filter([
            '@type' => match ($page->slug) {
                'about', 'about-us' => 'AboutPage',
                'contact', 'contact-us' => 'ContactPage',
                default => 'WebPage',
            },
            '@id' => $url.'#webpage',
            'url' => $url,
            'name' => $seo?->meta_title ?: $page->title,
            'description' => $seo?->meta_description,
            'datePublished' => $page->published_at?->toIso8601String(),
            'dateModified' => $page->updated_at?->toIso8601String(),
            'inLanguage' => 'en',
            'isPartOf' => ['@id' => url('/#website')],
            'publisher' => ['@id' => $this->organizationId()],
        ], fn (mixed $value): bool => $value !== null);

        // Extra fields an editor added in the SEO tab win.
        if (is_array($seo?->schema_custom) && ! array_is_list($seo->schema_custom)) {
            $node = array_replace($node, $seo->schema_custom);
        }

        return [$this->organization(), $node, $this->breadcrumb([
            ['Home', url('/')],
            [$seo?->breadcrumb_title ?: $page->title, $url],
        ])];
    }

    /** @return list<array<string, mixed>> */
    public function basic(): array
    {
        return [$this->organization()];
    }

    /** @return array<string, mixed> */
    protected function organization(): array
    {
        $schema = (array) $this->settings->get('schema', []);
        $logo = ThemeManager::mediaUrl($this->settings->get('branding.logo'));

        return array_filter([
            '@type' => ($schema['organization_type'] ?? null) ?: 'NewsMediaOrganization',
            '@id' => $this->organizationId(),
            'name' => ($schema['organization_name'] ?? null) ?: (string) tenant('name'),
            'url' => url('/'),
            'logo' => $logo !== null ? ['@type' => 'ImageObject', 'url' => url($logo)] : null,
            'sameAs' => array_values(array_filter((array) $this->settings->get('social', []))) ?: null,
            'foundingDate' => $schema['founding_date'] ?? null,
            'publishingPrinciples' => $schema['publishing_principles'] ?? null,
            'ethicsPolicy' => $schema['ethics_policy'] ?? null,
            'correctionsPolicy' => $schema['corrections_policy'] ?? null,
        ], fn (mixed $value): bool => $value !== null && $value !== '');
    }

    protected function organizationId(): string
    {
        return url('/#organization');
    }

    /** @return list<array{0: string, 1: string}> Home, parent category, category */
    protected function categoryCrumbs(Category $category): array
    {
        $crumbs = [['Home', url('/')]];

        if ($category->parent !== null) {
            $crumbs[] = [$category->parent->name, url($category->parent->url())];
        }

        $crumbs[] = [$category->name, url($category->url())];

        return $crumbs;
    }

    /**
     * @param  list<array{0: string, 1: string}>  $crumbs  [name, url]
     * @return array<string, mixed>
     */
    protected function breadcrumb(array $crumbs): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $crumb, int $i): array => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $crumb[0],
                'item' => $crumb[1],
            ], $crumbs, array_keys($crumbs)),
        ];
    }
}
