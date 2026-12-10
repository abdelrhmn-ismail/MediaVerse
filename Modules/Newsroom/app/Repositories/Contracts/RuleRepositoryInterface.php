<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Newsroom\Models\Rule;
use Modules\Newsroom\Models\RuleRun;

/**
 * @extends RepositoryInterface<Rule>
 */
interface RuleRepositoryInterface extends RepositoryInterface
{
    /** @return Collection<int, Rule> */
    public function active(): Collection;

    /** Ids of the targets the rule fired for since then. @return list<int> */
    public function firedFor(Rule $rule, string $targetType, CarbonInterface $since): array;

    public function logRun(Rule $rule, string $targetType, int $targetId, ?string $targetName, bool $ok, string $result): RuleRun;

    /** @return Collection<int, RuleRun> newest first */
    public function recentRuns(Rule $rule, int $limit): Collection;
}
