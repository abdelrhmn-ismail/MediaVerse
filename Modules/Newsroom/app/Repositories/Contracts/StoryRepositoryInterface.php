<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Newsroom\Models\Story;

/**
 * @extends RepositoryInterface<Story>
 */
interface StoryRepositoryInterface extends RepositoryInterface
{
    /** @return Collection<int, Story> the latest stories, newest first, with their article */
    public function latest(int $limit): Collection;

    /** @return Collection<int, Story> stories found or seen since then, to match new items against */
    public function seenSince(\Carbon\CarbonInterface $since): Collection;

    /** Marks found stories not seen since then as skipped; returns how many. */
    public function skipUnseenSince(\Carbon\CarbonInterface $since, string $reason): int;

    public function findByFingerprint(string $fingerprint): ?Story;

    /** @return Collection<int, Story> stories in the plan of that day (any status but skipped), by publish time, with category and article */
    public function plannedOn(\Carbon\CarbonInterface $date): Collection;

    /** @return Collection<int, Story> found stories not planned yet, seen since then, fit at least $minFit (or not rated), best score first */
    public function candidates(\Carbon\CarbonInterface $seenSince, int $minFit, int $limit): Collection;

    /** @return Collection<int, Story> planned stories of that day due by then (or without a time), by publish time, with category */
    public function dueForWriting(\Carbon\CarbonInterface $day, \Carbon\CarbonInterface $until, int $limit): Collection;

    /** Planned stories of earlier days that were never written become skipped; returns how many. */
    public function skipPlannedBefore(\Carbon\CarbonInterface $day, string $reason): int;

    /** Planned stories stuck in "writing" since before then (a crash) become failed; returns how many. */
    public function failStuckWriting(\Carbon\CarbonInterface $before, string $reason): int;

    /** @return Collection<int, Story> written stories whose article went live since then, with the article, newest first */
    public function publishedSince(\Carbon\CarbonInterface $since, int $limit): Collection;

    /** @return Collection<int, Story> stories with an update proposal waiting for an editor, with the article */
    public function withUpdateProposals(): Collection;

    /** Stories of that lane planned on that day (written or not, skipped ones left out). */
    public function countInLane(string $lane, \Carbon\CarbonInterface $day): int;

    /** @return Collection<int, Story> found stories rising since then, not planned or written yet, fastest first */
    public function risingSince(\Carbon\CarbonInterface $since, int $limit): Collection;

    /** @return Collection<int, Story> stories of that lane whose article is still marked breaking and went live before then, with the article */
    public function developingSince(\Carbon\CarbonInterface $before, string $lane): Collection;

    public function findByArticle(int $articleId): ?Story;

    /**
     * Of these articles, the ones the newsroom wrote as a dated report (news, fast lane, event
     * preview or result, data article): they are a record of their day and are not refreshed.
     *
     * @param  list<int>  $articleIds
     * @param  list<string>  $lanes
     * @return list<int>
     */
    public function datedArticleIds(array $articleIds, array $lanes): array;

    /**
     * Review outcomes of the last stories of that category and type that went through review
     * ("approved", "edited", "rejected"), newest first.
     *
     * @return list<string>
     */
    public function reviewOutcomes(?int $categoryId, string $type, int $limit): array;

    /** @return Collection<int, Story> written stories whose review outcome is not known yet, with the article (also when trashed) */
    public function awaitingOutcome(int $limit): Collection;

    /** @return array<string, int> stories planned on that day per status, plus "auto" (published on their own) */
    public function countsOn(\Carbon\CarbonInterface $day): array;

    /** The preview story written for an event (with its article), if any. */
    public function previewOfEvent(int $eventId): ?Story;

    /** Stories an editor approved with changes since a time, newest first, with what changed. @return Collection<int, Story> */
    public function editedSince(\Carbon\CarbonInterface $since, int $limit): Collection;

    /**
     * Live articles of the newsroom published in a period, with their category and type.
     *
     * @return Collection<int, Story>
     */
    public function publishedBetween(\Carbon\CarbonInterface $from, \Carbon\CarbonInterface $to): Collection;

    /** Stories found (new) since a time that are still waiting. */
    public function countFoundSince(\Carbon\CarbonInterface $since): int;

    /** The best scored new stories since a time (the radar's top, for the daily report). @return Collection<int, Story> */
    public function topFoundSince(\Carbon\CarbonInterface $since, int $limit): Collection;
}
