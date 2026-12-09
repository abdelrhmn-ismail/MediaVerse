<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Modules\Analytics\Repositories\Contracts\ReportRepositoryInterface;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Run;
use Modules\Newsroom\Repositories\Contracts\RunRepositoryInterface;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;

/**
 * The control room of a site's newsroom: today's pipeline (found → planned → writing → held →
 * waiting for review → published), each story's timeline of AI calls, and how the newsroom's
 * articles do against the ones people wrote.
 */
class ControlRoomService
{
    public const COMPARE_DAYS = 28;

    public function __construct(
        protected StoryRepositoryInterface $stories,
        protected RunRepositoryInterface $runs,
        protected ArticleRepositoryInterface $articles,
        protected ReportRepositoryInterface $reports,
        protected NewsroomService $newsroom,
    ) {
    }

    /**
     * @return array{found: int, planned: int, writing: int, held: int, failed: int, review: int, published: int, ai: array{requests: int, tokens: int, failed: int}}
     */
    public function pipeline(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $counts = $this->stories->countsOn($now);
        $of = static fn (StoryStatus $status): int => $counts[$status->value] ?? 0;

        return [
            'found' => $this->stories->countFoundSince($now->subDay()),
            'planned' => $of(StoryStatus::Planned),
            'writing' => $of(StoryStatus::Writing),
            'held' => $of(StoryStatus::Held),
            'failed' => $of(StoryStatus::Failed),
            'review' => $this->articles->countWithStatus(ArticleStatus::Pending),
            'published' => $this->articles->countPublishedBetween($now->startOfDay(), $now->endOfDay()),
            'ai' => $this->runs->todayTotals(),
        ];
    }

    /** @return Collection<int, Run> */
    public function timeline(int $storyId): Collection
    {
        return $this->runs->forStory($storyId);
    }

    /**
     * Articles published in the last COMPARE_DAYS by the newsroom (its desk author) and by people:
     * how many, average views and engaged seconds per view.
     *
     * @return array{ai: array{articles: int, views: int, engaged: int}, human: array{articles: int, views: int, engaged: int}}
     */
    public function aiVsHuman(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $from = $now->subDays(self::COMPARE_DAYS);
        $articles = $this->articles->livePublishedBetween($from, $now, 2000);
        $stats = $this->reports->forValues('article', $articles->pluck('id')->map(static fn ($id): string => (string) $id)->all(), $from, $now);
        $deskId = $this->newsroom->deskAuthor()->id;
        $groups = ['ai' => ['articles' => 0, 'views' => 0, 'engaged' => 0], 'human' => ['articles' => 0, 'views' => 0, 'engaged' => 0]];

        foreach ($articles as $article) {
            /** @var Article $article */
            $key = $article->author_id === $deskId ? 'ai' : 'human';
            $row = $stats->get((string) $article->id);
            $groups[$key]['articles']++;
            $groups[$key]['views'] += (int) ($row->page_views ?? 0);
            $groups[$key]['engaged'] += (int) ($row->engaged_seconds ?? 0);
        }

        foreach ($groups as $key => $g) {
            $groups[$key] = [
                'articles' => $g['articles'],
                'views' => $g['articles'] > 0 ? intdiv($g['views'], $g['articles']) : 0,
                'engaged' => $g['views'] > 0 ? intdiv($g['engaged'], $g['views']) : 0,
            ];
        }

        return $groups;
    }

    public function isEnabled(): bool
    {
        return $this->newsroom->isEnabled();
    }

    public function pausedEverywhere(): bool
    {
        return NewsroomService::pausedEverywhere();
    }

    public function setEnabled(bool $enabled): void
    {
        $this->newsroom->setEnabled($enabled);
    }
}
