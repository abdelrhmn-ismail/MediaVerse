<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Newsroom\Support\Headline;
use Modules\Seo\Repositories\Contracts\ArticleLinkRepositoryInterface;

/**
 * Internal links between a site's articles.
 * - Every saved article's links to other articles are recorded (article_links), for the orphan
 *   report (live articles nothing links to).
 * - When an article goes live, up to BACKLINKS older related articles get a "Read also" line
 *   pointing to it, and it gets a "More on" line with the topic pages it belongs to.
 * Added lines do not change an article's updated date (dateModified): they are not news.
 */
class InternalLinkService
{
    /** Older articles that get a link to a new one. */
    public const BACKLINKS = 3;

    /** "Read also" lines an article may collect, so old articles do not turn into link lists. */
    public const MAX_READ_ALSO = 3;

    /** Headline words two articles must share to count as related. */
    public const MIN_SHARED = 2;

    public const READ_ALSO = 'Read also:';

    public const MORE_ON = 'More on:';

    public function __construct(
        protected ArticleRepositoryInterface $articles,
        protected ArticleLinkRepositoryInterface $links,
        protected TopicService $topics,
    ) {
    }

    /** Records which articles this one links to. */
    public function index(Article $article): void
    {
        $this->links->replaceFor($article->id, array_values($this->articles->idsBySlugs($this->linkedSlugs((string) $article->body))));
    }

    /** An article just went live: links from related older articles, and to its topic pages. */
    public function published(Article $article): void
    {
        $this->linkBack($article);
        $this->addTopicLinks($article);
    }

    /**
     * Adds a "Read also" line pointing to $article in up to $max related live articles that do not
     * link to it yet (older ones first for a new article; any for an orphan). Returns how many.
     */
    public function linkBack(Article $article, int $max = self::BACKLINKS, bool $olderOnly = true): int
    {
        $words = Headline::words($article->title);
        $already = $this->links->linkersOf($article->id);
        $path = $article->url();
        $added = 0;

        $related = $this->articles->liveWithTitleWords($words, 40)
            ->reject(fn (Article $other): bool => $other->id === $article->id
                || in_array($other->id, $already, true)
                || ($olderOnly && $article->published_at !== null && $other->published_at?->gte($article->published_at))
                || substr_count((string) $other->body, self::READ_ALSO) >= self::MAX_READ_ALSO
                || str_contains((string) $other->body, 'href="'.$path.'"'))
            ->map(fn (Article $other): array => ['article' => $other, 'shared' => count(array_intersect($words, Headline::words($other->title)))])
            ->filter(fn (array $row): bool => $row['shared'] >= self::MIN_SHARED)
            ->sortByDesc('shared')
            ->take($max);

        foreach ($related as $row) {
            /** @var Article $other */
            $other = $row['article'];
            $line = '<p><strong>'.self::READ_ALSO.'</strong> <a href="'.e($path).'">'.e($article->title).'</a></p>';
            $this->articles->saveBodyQuietly($other, $this->insert((string) $other->body, $line));
            $added++;
        }

        return $added;
    }

    /** Adds a "More on" line with the article's active topic pages it does not link to yet. */
    public function addTopicLinks(Article $article): bool
    {
        $body = (string) $article->body;
        $links = [];

        foreach ($this->topics->matching($article) as $topic) {
            if (! str_contains($body, 'href="'.$topic->url().'"')) {
                $links[] = '<a href="'.e($topic->url()).'">'.e($topic->name).'</a>';
            }
        }

        if ($links === [] || str_contains($body, self::MORE_ON)) {
            return false;
        }

        $this->articles->saveBodyQuietly($article, $this->insert($body, '<p><strong>'.self::MORE_ON.'</strong> '.implode(', ', array_slice($links, 0, 3)).'</p>'));

        return true;
    }

    /** Re-reads the links of every article of the site (first run, or after an import). */
    public function reindexAll(): int
    {
        $count = 0;

        foreach ($this->articles->allForExport() as $article) {
            $this->index($article);
            $count++;
        }

        return $count;
    }

    /** @return array{linked: int, orphans: int} live articles with / without links pointing to them */
    public function summary(): array
    {
        return ['linked' => $this->links->countLinked(), 'orphans' => $this->links->countOrphans()];
    }

    /**
     * Slugs of the site's articles this HTML links to: relative links, or absolute links to one of
     * the site's own domains; the slug is the last part of the path.
     *
     * @return list<string>
     */
    public function linkedSlugs(string $html): array
    {
        preg_match_all('/<a\s[^>]*href="([^"]+)"/i', $html, $matches);
        $domains = array_map('strtolower', (array) (tenant()?->domains?->pluck('domain')->all() ?? []));
        $slugs = [];

        foreach ($matches[1] as $href) {
            $url = parse_url(html_entity_decode($href));
            $host = strtolower((string) ($url['host'] ?? ''));

            if ($host !== '' && ! in_array($host, $domains, true)) {
                continue;
            }

            $path = trim((string) ($url['path'] ?? ''), '/');

            if ($path === '' || str_starts_with($path, 'topic/') || str_starts_with($path, 'tag/') || str_starts_with($path, 'author/')) {
                continue;
            }

            $slugs[] = basename($path);
        }

        return array_values(array_unique($slugs));
    }

    /** Puts a line before the disclaimer and the sources list, or at the end. */
    protected function insert(string $body, string $line): string
    {
        $positions = array_filter([
            strpos($body, '<p><em>This article is for information only'),
            strpos($body, '<h2>Sources</h2>'),
        ], static fn ($p): bool => $p !== false);

        if ($positions === []) {
            return rtrim($body)."\n".$line;
        }

        $at = min($positions);

        return substr($body, 0, $at).$line."\n".substr($body, $at);
    }
}
