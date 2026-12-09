<?php

declare(strict_types=1);

namespace Modules\Distribution\Contracts;

use Modules\Distribution\Models\PushSubscription;

/**
 * Sends one web push message to a batch of browsers. The real one uses minishlink/web-push with
 * the platform's VAPID keys; tests bind a fake.
 */
interface PushSender
{
    /**
     * Returns the ids delivered, the ids the push service no longer knows (404/410: to delete),
     * how many failed otherwise, and the last error.
     *
     * @param  list<PushSubscription>  $subscriptions
     * @return array{sent: list<int>, expired: list<int>, failed: int, error: string|null}
     */
    public function send(array $subscriptions, string $payload): array;
}
