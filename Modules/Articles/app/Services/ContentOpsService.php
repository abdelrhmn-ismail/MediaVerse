<?php

declare(strict_types=1);

namespace Modules\Articles\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;

/**
 * Admin content operations for the selected site: editorial calendar and work queues.
 */
class ContentOpsService
{
    public function __construct(protected ArticleRepositoryInterface $articles)
    {
    }

    /**
     * A month as calendar weeks (Monday first). Each day: date, in-month flag, today flag,
     * and its scheduled / published articles.
     *
     * @return array{month: CarbonImmutable, weeks: list<list<array{date: CarbonImmutable, inMonth: bool, isToday: bool, scheduled: Collection, published: Collection}>>}
     */
    public function calendar(CarbonImmutable $month): array
    {
        $month = $month->startOfMonth();
        $start = $month->startOfWeek(CarbonImmutable::MONDAY);
        $end = $month->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);

        $byDay = $this->articles->scheduledAndPublishedBetween($start, $end->endOfDay())
            ->groupBy(fn (Article $article) => $article->published_at->toDateString());

        $weeks = [];

        for ($day = $start; $day->lte($end); $day = $day->addDay()) {
            $items = $byDay->get($day->toDateString(), collect());

            $weeks[intdiv((int) $start->diffInDays($day), 7)][] = [
                'date' => $day,
                'inMonth' => $day->month === $month->month,
                'isToday' => $day->isToday(),
                'scheduled' => $items->filter(fn (Article $a) => $a->status === ArticleStatus::Scheduled)->values(),
                'published' => $items->filter(fn (Article $a) => $a->status === ArticleStatus::Published)->values(),
            ];
        }

        return ['month' => $month, 'weeks' => array_values($weeks)];
    }

    /**
     * @return array{drafts: Collection, scheduled: Collection, published: Collection}
     */
    public function queues(int $limit = 6): array
    {
        return [
            'pending' => $this->articles->pendingReview($limit),
            'drafts' => $this->articles->latestDrafts($limit),
            'scheduled' => $this->articles->nextScheduled($limit),
            'published' => $this->articles->recentlyPublished($limit),
        ];
    }
}
