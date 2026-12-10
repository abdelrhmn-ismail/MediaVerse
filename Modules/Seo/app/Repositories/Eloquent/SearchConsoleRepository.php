<?php

declare(strict_types=1);

namespace Modules\Seo\Repositories\Eloquent;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Seo\Models\SearchConsoleInspection;
use Modules\Seo\Models\SearchConsolePage;
use Modules\Seo\Models\SearchConsoleQuery;
use Modules\Seo\Repositories\Contracts\SearchConsoleRepositoryInterface;

/**
 * @extends BaseRepository<SearchConsolePage>
 */
class SearchConsoleRepository extends BaseRepository implements SearchConsoleRepositoryInterface
{
    protected string $model = SearchConsolePage::class;

    public function savePages(array $rows): void
    {
        $dates = array_values(array_unique(array_column($rows, 'date')));

        if ($dates === []) {
            return;
        }

        SearchConsolePage::query()->whereIn('date', $dates)->delete();

        foreach (array_chunk($rows, 500) as $chunk) {
            SearchConsolePage::query()->insert($chunk);
        }
    }

    public function replaceQueries(array $rows): void
    {
        SearchConsoleQuery::query()->delete();

        foreach (array_chunk($rows, 500) as $chunk) {
            SearchConsoleQuery::query()->insert($chunk);
        }
    }

    public function saveInspection(string $path, ?int $articleId, string $verdict, ?string $coverage, ?CarbonInterface $lastCrawl): void
    {
        SearchConsoleInspection::query()->updateOrCreate(['path' => $path], [
            'article_id' => $articleId,
            'verdict' => $verdict,
            'coverage' => $coverage,
            'last_crawl_at' => $lastCrawl,
            'checked_at' => now(),
        ]);
    }

    public function inspectedSince(CarbonInterface $since): array
    {
        return SearchConsoleInspection::query()->where('checked_at', '>=', $since)->pluck('path')->all();
    }

    public function lastDate(): ?CarbonInterface
    {
        $date = SearchConsolePage::query()->max('date');

        return $date === null ? null : CarbonImmutable::parse($date);
    }

    public function totals(CarbonInterface $from, CarbonInterface $to): array
    {
        $row = SearchConsolePage::query()
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('SUM(clicks) clicks, SUM(impressions) impressions, SUM(position * impressions) / NULLIF(SUM(impressions), 0) position')
            ->first();

        return [
            'clicks' => (int) ($row->clicks ?? 0),
            'impressions' => (int) ($row->impressions ?? 0),
            'position' => $row?->position !== null ? round((float) $row->position, 1) : null,
        ];
    }

    public function pages(CarbonInterface $from, CarbonInterface $to, int $limit): Collection
    {
        return SearchConsolePage::query()
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('path, SUM(clicks) clicks, SUM(impressions) impressions, SUM(position * impressions) / NULLIF(SUM(impressions), 0) position')
            ->groupBy('path')
            ->orderByDesc('clicks')
            ->orderByDesc('impressions')
            ->limit($limit)
            ->toBase()
            ->get();
    }

    public function clicksByPath(CarbonInterface $from, CarbonInterface $to): array
    {
        return SearchConsolePage::query()
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('path, SUM(clicks) clicks')
            ->groupBy('path')
            ->pluck('clicks', 'path')
            ->map(static fn (mixed $clicks): int => (int) $clicks)
            ->all();
    }

    public function queriesRanking(float $from, float $to, int $minImpressions, int $limit): Collection
    {
        return SearchConsoleQuery::query()
            ->whereBetween('position', [$from, $to])
            ->where('impressions', '>=', $minImpressions)
            ->orderByDesc('impressions')
            ->limit($limit)
            ->get();
    }

    public function queriesFor(string $path, int $limit): Collection
    {
        return SearchConsoleQuery::query()->where('path', $path)->orderByDesc('impressions')->limit($limit)->get();
    }

    public function weakQueries(float $worseThan, int $minImpressions, int $limit): Collection
    {
        $queries = SearchConsoleQuery::query()
            ->selectRaw('query, SUM(impressions) impressions, MIN(position) position')
            ->groupBy('query')
            ->havingRaw('MIN(position) > ?', [$worseThan])
            ->havingRaw('SUM(impressions) >= ?', [$minImpressions])
            ->orderByDesc('impressions')
            ->limit($limit)
            ->get();

        if ($queries->isEmpty()) {
            return $queries;
        }

        $best = SearchConsoleQuery::query()->whereIn('query', $queries->pluck('query'))->orderBy('position')->get()->unique('query')->keyBy('query');

        return $queries->map(static function ($row) use ($best) {
            $row->path = $best->get($row->query)?->path;

            return $row;
        });
    }

        public function notIndexed(int $limit): Collection
    {
        return SearchConsoleInspection::query()->where('verdict', '!=', 'PASS')->latest('checked_at')->limit($limit)->get();
    }

    public function competingQueries(int $minImpressions, int $limit): array
    {
        $queries = SearchConsoleQuery::query()
            ->where('impressions', '>=', $minImpressions)
            ->selectRaw('query, COUNT(DISTINCT path) pages, SUM(impressions) total')
            ->groupBy('query')
            ->havingRaw('COUNT(DISTINCT path) >= 2')
            ->orderByDesc('total')
            ->limit($limit)
            ->pluck('query')
            ->all();

        if ($queries === []) {
            return [];
        }

        $rows = SearchConsoleQuery::query()
            ->whereIn('query', $queries)
            ->where('impressions', '>=', $minImpressions)
            ->orderByDesc('impressions')
            ->get()
            ->groupBy('query');

        return array_filter(array_map(static fn (string $q) => $rows->get($q), array_combine($queries, $queries)));
    }
}
