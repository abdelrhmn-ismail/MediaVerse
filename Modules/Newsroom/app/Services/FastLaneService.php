<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Modules\Articles\Services\ArticleService;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;

/**
 * The fast lane for breaking stories: a story the radar marks rising is written at once as a
 * short news piece, marked "Developing" (the article's breaking flag), and filed by the site's
 * review mode (published now in full auto). It does not wait behind the day's plan, but counts
 * in the daily maximum. While it is developing, new reporting is turned into updates every few
 * minutes (FollowUpService); after DEVELOPING_HOURS it becomes a normal article.
 */
class FastLaneService
{
    /** A rising story older than this is no longer breaking. */
    public const RISING_HOURS = 3;

    /** Hours an article stays "Developing". */
    public const DEVELOPING_HOURS = 12;

    public function __construct(
        protected StoryRepositoryInterface $stories,
        protected WriterService $writer,
        protected NewsroomService $newsroom,
        protected PlannerService $planner,
        protected ArticleService $articles,
    ) {
    }

    /**
     * Writes up to $limit rising stories now, inside the day's fast-lane and overall limits.
     *
     * @return array{written: int, held: int, failed: int, waiting_for_ai: bool, titles: list<string>}
     */
    public function run(int $limit = 1, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $result = ['written' => 0, 'held' => 0, 'failed' => 0, 'waiting_for_ai' => false, 'titles' => []];
        $today = $this->planner->today();
        $left = min(
            $limit,
            $this->newsroom->fastLanePerDay() - $this->stories->countInLane(WriterService::FAST_LANE, $now),
            $today['max'] - $today['total'],
        );

        if ($left <= 0) {
            return $result;
        }

        foreach ($this->stories->risingSince($now->subHours(self::RISING_HOURS), $left) as $story) {
            $this->stories->update($story, [
                'status' => StoryStatus::Writing,
                'lane' => WriterService::FAST_LANE,
                'type' => ArticleType::News,
                'plan_date' => $now->toDateString(),
                'publish_at' => $now,
            ]);

            $outcome = $this->writer->writeStory($story);

            if ($story->status === StoryStatus::Planned) {
                $result['waiting_for_ai'] = true;

                break;
            }

            match ($story->status) {
                StoryStatus::Done => $result['written']++,
                StoryStatus::Held => $result['held']++,
                default => $result['failed']++,
            };

            if ($outcome['article'] !== null) {
                $result['titles'][] = $outcome['article']->title;
            }
        }

        return $result;
    }

    /** Fast-lane articles published more than DEVELOPING_HOURS ago stop being "Developing". Returns how many. */
    public function endDeveloping(?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();
        $ended = 0;

        foreach ($this->stories->developingSince($now->subHours(self::DEVELOPING_HOURS), WriterService::FAST_LANE) as $story) {
            $this->articles->update($story->article, ['is_breaking' => false]);
            $ended++;
        }

        return $ended;
    }
}
