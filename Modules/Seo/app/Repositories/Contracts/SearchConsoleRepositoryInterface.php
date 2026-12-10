<?php

declare(strict_types=1);

namespace Modules\Seo\Repositories\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Modules\Core\Repositories\Contracts\RepositoryInterface;

/**
 * Google Search Console data of the site: clicks per page and day, queries per page (last 28
 * days), index status of recent articles.
 *
 * @extends RepositoryInterface<\Modules\Seo\Models\SearchConsolePage>
 */
interface SearchConsoleRepositoryInterface extends RepositoryInterface
{
    /** @param  list<array{date: string, path: string, clicks: int, impressions: int, position: float}>  $rows  replaces those dates */
    public function savePages(array $rows): void;

    /** @param  list<array{path: string, query: string, clicks: int, impressions: int, position: float}>  $rows  replaces every query */
    public function replaceQueries(array $rows): void;

    public function saveInspection(string $path, ?int $articleId, string $verdict, ?string $coverage, ?CarbonInterface $lastCrawl): void;

    /** @return list<string> paths inspected since then */
    public function inspectedSince(CarbonInterface $since): array;

    public function lastDate(): ?CarbonInterface;

    /** @return array{clicks: int, impressions: int, position: float|null} */
    public function totals(CarbonInterface $from, CarbonInterface $to): array;

    /** @return Collection<int, object{path: string, clicks: int, impressions: int, position: float}> by clicks */
    public function pages(CarbonInterface $from, CarbonInterface $to, int $limit): Collection;

    /** @return array<string, int> path => clicks */
    public function clicksByPath(CarbonInterface $from, CarbonInterface $to): array;

    /** @return Collection<int, \Modules\Seo\Models\SearchConsoleQuery> queries ranking between these positions, most impressions first */
    public function queriesRanking(float $from, float $to, int $minImpressions, int $limit): Collection;

    /** @return Collection<int, \Modules\Seo\Models\SearchConsoleQuery> the page's queries, most impressions first */
    public function queriesFor(string $path, int $limit): Collection;

    /**
     * Searches with real impressions where even the site's best page ranks below $worseThan:
     * rows of query, impressions (all pages), position (the best page's) and path (that page).
     */
    public function weakQueries(float $worseThan, int $minImpressions, int $limit): Collection;

    /** @return Collection<int, \Modules\Seo\Models\SearchConsoleInspection> pages Google has not indexed, newest check first */
    public function notIndexed(int $limit): Collection;

    /**
     * Searches for which two or more of the site's pages each had at least $minImpressions
     * impressions (28 days), most impressions first: the pages compete with each other.
     *
     * @return array<string, Collection<int, \Modules\Seo\Models\SearchConsoleQuery>> query => its rows
     */
    public function competingQueries(int $minImpressions, int $limit): array;
}
