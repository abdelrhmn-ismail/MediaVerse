<?php

declare(strict_types=1);

namespace Modules\Distribution\Repositories\Contracts;

use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Distribution\Models\PushSubscription;

/**
 * @extends RepositoryInterface<PushSubscription>
 */
interface PushSubscriptionRepositoryInterface extends RepositoryInterface
{
    /** Adds the browser, or updates its keys when it is already there (same endpoint). */
    public function saveByEndpoint(string $endpoint, string $publicKey, string $authToken, string $encoding): PushSubscription;

    public function deleteByEndpoint(string $endpoint): bool;

    public function total(): int;

    /** @return iterable<PushSubscription> every subscription, loaded in chunks */
    public function everyone(): iterable;

    /** @param  list<int>  $ids */
    public function deleteIds(array $ids): int;

    /** @param  list<int>  $ids */
    public function markSent(array $ids): void;
}
