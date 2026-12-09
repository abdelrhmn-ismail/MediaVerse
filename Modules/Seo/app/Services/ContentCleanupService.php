<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Modules\Analytics\Repositories\Contracts\ReportRepositoryInterface;
use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Articles\Services\ArticleService;
use Modules\Seo\Enums\RedirectType;
use Modules\Seo\Repositories\Contracts\SearchConsoleRepositoryInterface;

/**
 * Weak content of a site, with the fixes:
 * - competing articles: two or more of the site's articles shown for the same Google search
 *   (Search Console); "Merge" archives one and sends its URL to the other with a 301;
 * - old articles nobody reads: live for STALE_DAYS+, no views and no Google clicks in the last
 *   QUIET_DAYS; "Retire" archives one and sends its URL to its category with a 301.
 * Thin tag pages are already kept out of search results by the index rules.
 */
class ContentCleanupService
{
    /** Impressions each page needs on a search to count as competing. */
    public const MIN_IMPRESSIONS = 20;

    public const STALE_DAYS = 120;

    public const QUIET_DAYS = 60;

    public function __construct(
        protected SearchConsoleRepositoryInterface $searchConsole,
        protected ArticleRepositoryInterface $articles,
        protected ArticleService $articleService,
        protected RedirectService $redirects,
        protected ReportRepositoryInterface $reports,
    ) {
    }

    /**
     * @return list<array{query: string, pages: list<array{path: string, clicks: int, impressions: int, position: float, article: Article|null}>}>
     */
    public function competing(int $limit = 30): array
    {
        $groups = $this->searchConsole->competingQueries(self::MIN_IMPRESSIONS, $limit);

        if ($groups === []) {
            return [];
        }

        $slugs = collect($groups)->flatten(1)->map(fn ($row): string => basename(trim((string) parse_url((string) $row->path, PHP_URL_PATH), '/')))->unique()->values()->all();
        $ids = $this->articles->idsBySlugs($slugs);
        $articles = $this->articles->liveByIds(array_values($ids));
        $result = [];

        foreach ($groups as $query => $rows) {
            $pages = $rows->map(function ($row) use ($ids, $articles): array {
                $slug = basename(trim((string) parse_url((string) $row->path, PHP_URL_PATH), '/'));

                return [
                    'path' => (string) $row->path,
                    'clicks' => (int) $row->clicks,
                    'impressions' => (int) $row->impressions,
                    'position' => round((float) $row->position, 1),
                    'article' => isset($ids[$slug]) ? $articles->get($ids[$slug]) : null,
                ];
            })->filter(fn (array $page): bool => $page['article'] !== null)->values()->all();

            // Only real competition between two live articles.
            if (count($pages) >= 2) {
                $result[] = ['query' => (string) $query, 'pages' => $pages];
            }
        }

        return $result;
    }

    /**
     * Live articles older than STALE_DAYS with no views and no Google clicks in QUIET_DAYS.
     *
     * @return Collection<int, Article>
     */
    public function stale(int $limit = 50, ?CarbonImmutable $now = null): Collection
    {
        $now ??= CarbonImmutable::now();
        $old = $this->articles->livePublishedBetween(CarbonImmutable::create(2000), $now->subDays(self::STALE_DAYS), 2000);

        if ($old->isEmpty()) {
            return collect();
        }

        $quietFrom = $now->subDays(self::QUIET_DAYS);
        $views = $this->reports->forValues('article', $old->pluck('id')->map(static fn ($id): string => (string) $id)->all(), $quietFrom, $now);
        $clicks = $this->searchConsole->clicksByPath($quietFrom, $now);

        return $old->filter(function (Article $article) use ($views, $clicks): bool {
            $path = $article->url();

            return (int) ($views->get((string) $article->id)->page_views ?? 0) === 0
                && (int) ($clicks[$path] ?? $clicks[url($path)] ?? 0) === 0;
        })->take($limit)->values()->toBase();
    }

    /**
     * Archives $from and redirects its URL to $into (301).
     *
     * @throws ValidationException
     */
    public function merge(Article $from, Article $into, ?int $adminUserId = null): void
    {
        if ($from->id === $into->id || ! $into->isLive()) {
            throw ValidationException::withMessages(['into' => __('seo.errors.merge_target')]);
        }

        $this->retireTo($from, $into->url(), $adminUserId);
    }

    /** Archives an old article and redirects its URL to its category (301). */
    public function retire(Article $article, ?int $adminUserId = null): void
    {
        $this->retireTo($article, $article->category?->url() ?? '/', $adminUserId);
    }

    protected function retireTo(Article $article, string $target, ?int $adminUserId): void
    {
        $from = $article->url();
        $this->articleService->archive($article, $adminUserId);

        try {
            $this->redirects->create(['from_path' => $from, 'to_path' => $target, 'status_code' => RedirectType::Permanent]);
        } catch (ValidationException) {
            // A redirect for this path already exists: keep it.
        }
    }
}
