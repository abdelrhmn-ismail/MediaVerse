<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Modules\Analytics\Repositories\Contracts\ReportRepositoryInterface;
use Modules\Newsroom\Support\Headline;
use Throwable;

/**
 * What people look up, as a signal for the trend radar (free, no keys):
 * - Wikipedia's most-read English pages of the last full day (Wikimedia pageviews API);
 * - the site's own internal searches of the last 7 days that found nothing (readers asked for it,
 *   the site does not have it), each counted as 1,000 views.
 *
 * A story gets the views of every term whose words all appear in its headlines.
 */
class InterestService
{
    public const WIKIPEDIA = 'https://wikimedia.org/api/rest_v1/metrics/pageviews/top/en.wikipedia/all-access';

    /** Views one internal search without results counts as. */
    public const SEARCH_WEIGHT = 1000;

    /** Wikipedia pages that are always on top and say nothing about the news. */
    private const ALWAYS_ON_TOP = ['Main Page', 'Google', 'YouTube', 'Facebook', 'Wikipedia', 'Instagram', 'Bible', 'XXX', 'Pornhub', 'XHamster'];

    public function __construct(
        protected ReportRepositoryInterface $reports,
    ) {
    }

    /**
     * Terms people look up, with their headline words and weight.
     *
     * @return list<array{term: string, words: list<string>, views: int, kind: string}>
     */
    public function terms(): array
    {
        $terms = [];

        foreach ($this->wikipedia() as $title => $views) {
            $terms[] = ['term' => $title, 'words' => Headline::words($title), 'views' => $views, 'kind' => 'wikipedia'];
        }

        foreach ($this->siteSearches() as $term => $count) {
            $terms[] = ['term' => $term, 'words' => Headline::words($term), 'views' => $count * self::SEARCH_WEIGHT, 'kind' => 'search'];
        }

        return array_values(array_filter($terms, static fn (array $t): bool => $t['words'] !== [] && max(array_map('mb_strlen', $t['words'])) >= 4));
    }

    /**
     * Views of the terms whose words all appear in the story's headline words.
     *
     * @param  list<string>  $storyWords  every headline word of the story's items
     * @param  list<array{term: string, words: list<string>, views: int, kind: string}>  $terms
     */
    public static function interestOf(array $storyWords, array $terms): int
    {
        $set = array_flip($storyWords);
        $views = 0;

        foreach ($terms as $term) {
            if (array_diff_key(array_flip($term['words']), $set) === []) {
                $views += $term['views'];
            }
        }

        return $views;
    }

    /**
     * Yesterday's most-read English Wikipedia articles (the day before when yesterday is not
     * ready yet), title => views. Kept for six hours.
     *
     * @return array<string, int>
     */
    public function wikipedia(): array
    {
        if (! config('newsroom.discovery.wikipedia', true)) {
            return [];
        }

        return Cache::remember('newsroom:wikipedia-top:'.now()->format('Y-m-d').'-'.intdiv((int) now()->format('G'), 6), now()->addHours(6), function (): array {
            foreach ([1, 2] as $daysAgo) {
                $day = CarbonImmutable::now('UTC')->subDays($daysAgo);

                try {
                    $response = Http::withHeaders(['User-Agent' => PageReader::USER_AGENT])
                        ->connectTimeout(10)->timeout(20)
                        ->get(self::WIKIPEDIA.'/'.$day->format('Y/m/d'));
                } catch (Throwable) {
                    return [];
                }

                if ($response->successful()) {
                    return $this->parseWikipedia((array) $response->json('items.0.articles', []));
                }
            }

            return [];
        });
    }

    /**
     * @param  list<array{article?: string, views?: int}>  $articles
     * @return array<string, int>
     */
    public function parseWikipedia(array $articles): array
    {
        $top = [];

        foreach ($articles as $row) {
            $title = str_replace('_', ' ', (string) ($row['article'] ?? ''));

            // Special pages, talk pages, lists of deaths and the like are not news topics.
            if ($title === '' || str_contains($title, ':') || in_array($title, self::ALWAYS_ON_TOP, true) || str_starts_with($title, 'Deaths in') || str_starts_with($title, 'List of')) {
                continue;
            }

            $top[$title] = (int) ($row['views'] ?? 0);

            if (count($top) >= 500) {
                break;
            }
        }

        return $top;
    }

    /**
     * The site's internal searches without results of the last 7 days, term => searches.
     *
     * @return array<string, int>
     */
    public function siteSearches(): array
    {
        try {
            return $this->reports->searchTerms(now()->subDays(7), now(), 50, true)
                ->mapWithKeys(static fn (object $row): array => [(string) $row->term => (int) $row->zero_result_searches])
                ->all();
        } catch (Throwable) {
            return [];
        }
    }
}
