<?php

declare(strict_types=1);

namespace Modules\Distribution\Repositories\Eloquent;

use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Distribution\Models\PushSubscription;
use Modules\Distribution\Repositories\Contracts\PushSubscriptionRepositoryInterface;

/**
 * @extends BaseRepository<PushSubscription>
 */
class PushSubscriptionRepository extends BaseRepository implements PushSubscriptionRepositoryInterface
{
    protected string $model = PushSubscription::class;

    public function saveByEndpoint(string $endpoint, string $publicKey, string $authToken, string $encoding): PushSubscription
    {
        return $this->query()->updateOrCreate(
            ['endpoint_hash' => hash('sha256', $endpoint)],
            ['endpoint' => $endpoint, 'public_key' => $publicKey, 'auth_token' => $authToken, 'content_encoding' => $encoding],
        );
    }

    public function deleteByEndpoint(string $endpoint): bool
    {
        return $this->query()->where('endpoint_hash', hash('sha256', $endpoint))->delete() > 0;
    }

    public function total(): int
    {
        return $this->query()->count();
    }

    public function everyone(): iterable
    {
        return $this->query()->lazyById(500);
    }

    public function deleteIds(array $ids): int
    {
        return $ids === [] ? 0 : $this->query()->whereKey($ids)->delete();
    }

    public function markSent(array $ids): void
    {
        foreach (array_chunk($ids, 1000) as $chunk) {
            $this->query()->whereKey($chunk)->update(['last_sent_at' => now()]);
        }
    }
}
