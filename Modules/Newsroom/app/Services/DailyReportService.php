<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;

/** The newsroom's day in numbers for the current site (Telegram daily report). */
class DailyReportService
{
    public function __construct(
        protected StoryRepositoryInterface $stories,
        protected ArticleRepositoryInterface $articles,
    ) {
    }

    /**
     * @return array{planned: int, written: int, auto: int, held: int, failed: int, waiting_review: int, published: int}
     */
    public function forSite(CarbonImmutable $day): array
    {
        $counts = $this->stories->countsOn($day);
        $of = static fn (StoryStatus $status): int => $counts[$status->value] ?? 0;

        return [
            'planned' => array_sum(array_diff_key($counts, ['auto' => 0, StoryStatus::Skipped->value => 0])),
            'written' => $of(StoryStatus::Done),
            'auto' => $counts['auto'] ?? 0,
            'held' => $of(StoryStatus::Held),
            'failed' => $of(StoryStatus::Failed),
            'waiting_review' => $this->articles->countWithStatus(ArticleStatus::Pending),
            'published' => $this->articles->countPublishedBetween($day->startOfDay(), $day->endOfDay()),
        ];
    }

    /**
     * @param  array<string, array<string, int>>  $sites  site name => forSite()
     */
    public static function message(CarbonImmutable $day, array $sites): string
    {
        $lines = ['📊 <b>Newsroom · '.$day->format('D j M Y').'</b>'];

        foreach ($sites as $name => $r) {
            $lines[] = "\n<b>".e($name)."</b>\n"
                ."Published {$r['published']} · written {$r['written']} of {$r['planned']} planned ({$r['auto']} on their own)\n"
                ."Waiting for review {$r['waiting_review']} · held {$r['held']} · failed {$r['failed']}";
        }

        return implode("\n", $lines);
    }
}
