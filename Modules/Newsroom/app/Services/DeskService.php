<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;

/**
 * Runs the day's plan: writes the planned stories a little before their publish time, one after
 * the other, so each article is ready (or held for a person) when its slot comes.
 */
class DeskService
{
    /** Minutes before its publish time a planned story is written. */
    public const LEAD_MINUTES = 60;

    /** A planned story still "writing" after this many minutes was stopped by a crash. */
    public const STUCK_MINUTES = 30;

    public function __construct(
        protected WriterService $writer,
        protected StoryRepositoryInterface $stories,
    ) {
    }

    /**
     * Writes up to $limit planned stories of today whose time is near. Stops early when no AI
     * answers: the rest stay planned for the next run.
     *
     * @return array{written: int, held: int, failed: int, waiting_for_ai: bool, titles: list<string>}
     */
    public function writeDue(int $limit, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $result = ['written' => 0, 'held' => 0, 'failed' => 0, 'waiting_for_ai' => false, 'titles' => []];

        $this->stories->skipPlannedBefore($now->startOfDay(), 'Not written on its planned day.');
        $this->stories->failStuckWriting($now->subMinutes(self::STUCK_MINUTES), 'Stopped while writing. Press "Write now" to try again.');

        foreach ($this->stories->dueForWriting($now, $now->addMinutes(self::LEAD_MINUTES), $limit) as $story) {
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
}
