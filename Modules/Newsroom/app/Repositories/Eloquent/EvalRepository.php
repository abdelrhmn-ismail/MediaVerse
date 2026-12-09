<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Eloquent;

use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Newsroom\Models\EvalResult;
use Modules\Newsroom\Repositories\Contracts\EvalRepositoryInterface;

/**
 * @extends BaseRepository<EvalResult>
 */
class EvalRepository extends BaseRepository implements EvalRepositoryInterface
{
    protected string $model = EvalResult::class;

    public function runs(int $limit): array
    {
        return $this->query()
            ->selectRaw('run, MAX(prompt_version) prompt_version, COUNT(*) topics, AVG(score) score, MAX(created_at) at')
            ->groupBy('run')
            ->orderByDesc('at')
            ->limit($limit)
            ->get()
            ->map(static fn ($r): array => ['run' => (string) $r->run, 'prompt_version' => (string) $r->prompt_version, 'topics' => (int) $r->topics, 'score' => round((float) $r->score, 1), 'at' => (string) $r->at])
            ->all();
    }
}
