<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Eloquent;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Newsroom\Models\AiUsage;
use Modules\Newsroom\Repositories\Contracts\AiUsageRepositoryInterface;

/**
 * @extends BaseRepository<AiUsage>
 */
class AiUsageRepository extends BaseRepository implements AiUsageRepositoryInterface
{
    protected string $model = AiUsage::class;

    public function today(string $provider, string $model): ?AiUsage
    {
        return $this->query()
            ->whereDate('date', today())
            ->where('provider', $provider)
            ->where('model', $model)
            ->first();
    }

    public function providerRequestsToday(string $provider): int
    {
        return (int) $this->query()->whereDate('date', today())->where('provider', $provider)->sum('requests');
    }

    public function addUse(string $provider, string $model, int $tokens, array $limits = []): void
    {
        $row = $this->row($provider, $model);
        $extra = $limits === [] ? [] : ['provider_limits' => json_encode($limits), 'limits_checked_at' => now()];

        $this->query()->whereKey($row->getKey())->incrementEach(['requests' => 1, 'tokens' => max(0, $tokens)], $extra);
    }

    public function addFailure(string $provider, string $model, ?CarbonInterface $restUntil, string $error): void
    {
        $row = $this->row($provider, $model);
        $this->query()->whereKey($row->getKey())->increment('failures', 1, [
            'last_error' => mb_substr($error, 0, 500),
            'cooldown_until' => $restUntil ?? $row->cooldown_until,
        ]);
    }

    public function forToday(): Collection
    {
        return $this->query()->whereDate('date', today())->orderBy('provider')->orderBy('model')->get();
    }

    protected function row(string $provider, string $model): AiUsage
    {
        return $this->query()->firstOrCreate(
            ['date' => today()->toDateString(), 'provider' => $provider, 'model' => $model],
        );
    }
}
