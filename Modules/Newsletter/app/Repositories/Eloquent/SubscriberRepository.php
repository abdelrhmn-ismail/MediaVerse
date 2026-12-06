<?php

declare(strict_types=1);

namespace Modules\Newsletter\Repositories\Eloquent;

use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Newsletter\Enums\SubscriberStatus;
use Modules\Newsletter\Models\Subscriber;
use Modules\Newsletter\Repositories\Contracts\SubscriberRepositoryInterface;

/**
 * @extends BaseRepository<Subscriber>
 */
class SubscriberRepository extends BaseRepository implements SubscriberRepositoryInterface
{
    protected string $model = Subscriber::class;

    public function findByEmail(string $email): ?Subscriber
    {
        return $this->query()->where('email', $email)->first();
    }

    public function findByToken(string $token): ?Subscriber
    {
        return $this->query()->where('token', $token)->first();
    }

    public function countByStatus(SubscriberStatus $status): int
    {
        return $this->query()->where('status', $status)->count();
    }

    public function allForExport(?SubscriberStatus $status = null): iterable
    {
        return $this->query()
            ->when($status, fn ($query) => $query->where('status', $status))
            ->lazyByIdDesc(500);
    }
}
