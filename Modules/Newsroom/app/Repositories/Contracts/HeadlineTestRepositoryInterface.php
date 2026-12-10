<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Newsroom\Models\HeadlineTest;

/**
 * @extends RepositoryInterface<HeadlineTest>
 */
interface HeadlineTestRepositoryInterface extends RepositoryInterface
{
    /** @return Collection<int, HeadlineTest> */
    public function running(): Collection;

    public function runningFor(int $articleId): ?HeadlineTest;

    /** Articles that ever had a test (they get no second one on their own). @return list<int> */
    public function testedArticleIds(): array;

    /** The last decided tests that had a clear winner, newest first. @return Collection<int, HeadlineTest> */
    public function decidedWithWinner(int $limit): Collection;
}
