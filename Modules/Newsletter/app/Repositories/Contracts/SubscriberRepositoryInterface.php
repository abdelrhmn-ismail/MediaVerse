<?php

declare(strict_types=1);

namespace Modules\Newsletter\Repositories\Contracts;

use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Newsletter\Enums\SubscriberStatus;
use Modules\Newsletter\Models\Subscriber;

/**
 * @extends RepositoryInterface<Subscriber>
 */
interface SubscriberRepositoryInterface extends RepositoryInterface
{
    public function findByEmail(string $email): ?Subscriber;

    public function findByToken(string $token): ?Subscriber;

    public function countByStatus(SubscriberStatus $status): int;

    /** @return iterable<Subscriber> newest first, loaded in chunks */
    public function allForExport(?SubscriberStatus $status = null): iterable;
}
