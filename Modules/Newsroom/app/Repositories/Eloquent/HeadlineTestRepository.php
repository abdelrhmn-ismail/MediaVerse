<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Newsroom\Enums\HeadlineTestStatus;
use Modules\Newsroom\Models\HeadlineTest;
use Modules\Newsroom\Repositories\Contracts\HeadlineTestRepositoryInterface;

/**
 * @extends BaseRepository<HeadlineTest>
 */
class HeadlineTestRepository extends BaseRepository implements HeadlineTestRepositoryInterface
{
    protected string $model = HeadlineTest::class;

    public function running(): Collection
    {
        return $this->query()->with('article')->where('status', HeadlineTestStatus::Running)->orderBy('id')->get();
    }

    public function runningFor(int $articleId): ?HeadlineTest
    {
        return $this->query()->where('article_id', $articleId)->where('status', HeadlineTestStatus::Running)->first();
    }

    public function testedArticleIds(): array
    {
        return $this->query()->distinct()->pluck('article_id')->map(static fn ($id): int => (int) $id)->all();
    }

    public function decidedWithWinner(int $limit): Collection
    {
        return $this->query()
            ->where('status', HeadlineTestStatus::Done)
            ->whereNotNull('winner')
            ->where('result', 'like', 'Clear winner%')
            ->latest('updated_at')
            ->limit($limit)
            ->get();
    }
}
