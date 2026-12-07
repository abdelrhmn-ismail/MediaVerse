<?php

declare(strict_types=1);

namespace Modules\Media\Support;

/** What media:move-to-r2 did (or would do, in a dry run) for one site. */
final class MediaMoveReport
{
    /** Files copied to the target disk. */
    public int $copied = 0;

    /** Files already on the target disk at their new path (an earlier run): not copied again. */
    public int $alreadyThere = 0;

    /** Stored paths whose file is on neither disk: left as they are. @var list<string> */
    public array $missing = [];

    /** Files the target disk refused. @var list<string> */
    public array $failed = [];

    /** Stored paths changed, per kind: settings, articles, pages, categories, authors, seo, library. @var array<string, int> */
    public array $updated = [];

    public function __construct(
        public readonly string $site,
        public readonly bool $dryRun,
    ) {
    }

    public function countUpdate(string $kind, int $count = 1): void
    {
        $this->updated[$kind] = ($this->updated[$kind] ?? 0) + $count;
    }

    public function totalUpdated(): int
    {
        return array_sum($this->updated);
    }
}
