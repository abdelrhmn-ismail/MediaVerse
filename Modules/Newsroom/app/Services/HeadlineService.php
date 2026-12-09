<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Illuminate\Support\Str;
use Modules\Articles\Models\Article;
use Modules\Articles\Services\ArticleService;
use Modules\Seo\Services\SeoService;

/**
 * Better search titles from Search Console data: the AI reads the queries an article is shown
 * for and proposes the SEO title and description that match them (only facts already in the
 * article). An editor applies them; the article's headline and URL stay as they are.
 */
class HeadlineService
{
    public function __construct(
        protected AiService $ai,
        protected ArticleService $articles,
    ) {
    }

    /**
     * @param  list<array{query: string, clicks: int, impressions: int, position: float}>  $queries
     * @return array{meta_title: string, meta_description: string, reason: string}
     */
    public function suggest(Article $article, array $queries): array
    {
        $lines = implode("\n", array_map(static fn (array $q): string => "- \"{$q['query']}\": {$q['impressions']} impressions, {$q['clicks']} clicks, position {$q['position']}", $queries));
        $text = Str::limit(trim((string) preg_replace('/\s+/u', ' ', strip_tags($article->bodyHtml()))), 2500);

        $result = $this->ai->json(
            'headline',
            'You are an SEO editor for an English news site. You write search titles and descriptions that match what people search for, without clickbait and without claims the article does not make.',
            "Article headline: {$article->title}\n"
            .'Current SEO title: '.($article->seo?->meta_title ?: $article->title)."\n"
            .'Current description: '.($article->seo?->meta_description ?: $article->excerpt)."\n"
            ."Article text (start): {$text}\n\n"
            ."Google Search queries the article is shown for (last 28 days):\n{$lines}\n\n"
            .'Write a better SEO title (max 60 characters, the main query near the start) and meta description (120–155 characters) for these searches. '
            .'Return JSON: {"meta_title": "...", "meta_description": "...", "reason": "one sentence: why this should earn more clicks"}.',
            800,
            ['article_id' => $article->id],
        );

        return [
            'meta_title' => Str::limit(trim(strip_tags((string) ($result->data['meta_title'] ?? ''))), 70, ''),
            'meta_description' => Str::limit(trim(strip_tags((string) ($result->data['meta_description'] ?? ''))), 170, ''),
            'reason' => Str::limit(trim(strip_tags((string) ($result->data['reason'] ?? ''))), 300, ''),
        ];
    }

    public function apply(Article $article, string $metaTitle, string $metaDescription, ?int $adminUserId = null): Article
    {
        // The other SEO fields are sent as they are, so nothing else changes.
        $seo = $article->seo !== null ? $article->seo->only(SeoService::FIELDS) : [];

        return $this->articles->update($article, ['seo' => ['meta_title' => $metaTitle, 'meta_description' => $metaDescription] + $seo], $adminUserId);
    }
}
