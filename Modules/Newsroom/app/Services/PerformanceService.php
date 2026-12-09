<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Modules\Analytics\Repositories\Contracts\ReportRepositoryInterface;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;

/**
 * The learning loop: how the newsroom's articles of the last DAYS did with readers, per category
 * and article type (views and engaged seconds per view, from the Analytics roll-ups). The planner
 * gets the best and weakest groups, so it writes more of what readers actually read to the end.
 */
class PerformanceService
{
    public const DAYS = 28;

    /** Fewest articles in a group before it says anything. */
    public const MIN_ARTICLES = 3;

    public function __construct(
        protected StoryRepositoryInterface $stories,
        protected ReportRepositoryInterface $reports,
    ) {
    }

    /**
     * @return list<array{category: string, type: string, articles: int, views: int, engaged: int}> per group: articles, average views, average engaged seconds per view; best first
     */
    public function groups(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $from = $now->subDays(self::DAYS);
        $stories = $this->stories->publishedBetween($from, $now);

        if ($stories->isEmpty()) {
            return [];
        }

        $stats = $this->reports->forValues('article', $stories->pluck('article_id')->map(static fn ($id): string => (string) $id)->all(), $from, $now);
        $groups = [];

        foreach ($stories as $story) {
            /** @var Story $story */
            $key = ($story->category?->name ?? 'No category').'|'.($story->type ?? ArticleType::News)->value;
            $row = $stats->get((string) $story->article_id);
            $groups[$key] ??= ['articles' => 0, 'views' => 0, 'engaged' => 0];
            $groups[$key]['articles']++;
            $groups[$key]['views'] += (int) ($row->page_views ?? 0);
            $groups[$key]['engaged'] += (int) ($row->engaged_seconds ?? 0);
        }

        $rows = [];

        foreach ($groups as $key => $g) {
            if ($g['articles'] < self::MIN_ARTICLES) {
                continue;
            }

            [$category, $type] = explode('|', $key);
            $rows[] = [
                'category' => $category,
                'type' => $type,
                'articles' => $g['articles'],
                'views' => intdiv($g['views'], $g['articles']),
                'engaged' => $g['views'] > 0 ? intdiv($g['engaged'], $g['views']) : 0,
            ];
        }

        usort($rows, static fn (array $a, array $b): int => [$b['views'] * max(1, $b['engaged']), $b['articles']] <=> [$a['views'] * max(1, $a['engaged']), $a['articles']]);

        return $rows;
    }

    /** Lines for the planner's prompt ('' when there is not enough data yet). */
    public function forPlanner(?CarbonImmutable $now = null): string
    {
        $rows = $this->groups($now);

        if (count($rows) < 2) {
            return '';
        }

        $line = static fn (array $r): string => "- {$r['category']} {$r['type']}: {$r['articles']} articles, {$r['views']} views and {$r['engaged']}s read per view on average";
        $best = array_slice($rows, 0, 3);
        $weak = array_slice(array_reverse($rows), 0, 2);

        return "How readers took this site's articles in the last ".self::DAYS." days (favour what works, but news value comes first):\n"
            ."Best:\n".implode("\n", array_map($line, $best))."\n"
            ."Weakest:\n".implode("\n", array_map($line, $weak));
    }
}
