<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Eloquent;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Newsroom\Models\Rule;
use Modules\Newsroom\Models\RuleRun;
use Modules\Newsroom\Repositories\Contracts\RuleRepositoryInterface;

/**
 * @extends BaseRepository<Rule>
 */
class RuleRepository extends BaseRepository implements RuleRepositoryInterface
{
    protected string $model = Rule::class;

    public function active(): Collection
    {
        return $this->query()->where('is_active', true)->orderBy('id')->get();
    }

    public function firedFor(Rule $rule, string $targetType, CarbonInterface $since): array
    {
        return RuleRun::query()
            ->where('rule_id', $rule->id)
            ->where('target_type', $targetType)
            ->where('created_at', '>=', $since)
            ->pluck('target_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }

    public function logRun(Rule $rule, string $targetType, int $targetId, ?string $targetName, bool $ok, string $result): RuleRun
    {
        /** @var RuleRun $run */
        $run = RuleRun::query()->create([
            'rule_id' => $rule->id, 'target_type' => $targetType, 'target_id' => $targetId,
            'target_name' => $targetName, 'ok' => $ok, 'result' => $result, 'created_at' => now(),
        ]);

        $rule->forceFill(['last_fired_at' => now(), 'fired_count' => $rule->fired_count + 1])->save();

        return $run;
    }

    public function recentRuns(Rule $rule, int $limit): Collection
    {
        return RuleRun::query()->where('rule_id', $rule->id)->latest('id')->limit($limit)->get();
    }

    public function delete(Model $model): void
    {
        RuleRun::query()->where('rule_id', $model->getKey())->delete();
        parent::delete($model);
    }
}
