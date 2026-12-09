<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Newsroom\Models\AiUsage;

/**
 * @extends RepositoryInterface<AiUsage>
 */
interface AiUsageRepositoryInterface extends RepositoryInterface
{
    /** Today's row of a provider model, or null when it has not been used today. */
    public function today(string $provider, string $model): ?AiUsage;

    /** Requests made today by every model of a provider (for limits counted per account). */
    public function providerRequestsToday(string $provider): int;

    /** @param  array<string, int|string>  $limits  what the provider says is left (kept when empty) */
    public function addUse(string $provider, string $model, int $tokens, array $limits = []): void;

    public function addFailure(string $provider, string $model, ?CarbonInterface $restUntil, string $error): void;

    /** @return Collection<int, AiUsage> */
    public function forToday(): Collection;
}
