<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Newsroom\Enums\AlertKind;
use Modules\Newsroom\Models\Alert;

/**
 * @extends RepositoryInterface<Alert>
 */
interface AlertRepositoryInterface extends RepositoryInterface
{
    public function existsSince(AlertKind $kind, string $subject, CarbonInterface $since): bool;

    /** Alerts not closed yet from $since on, newest first. @return Collection<int, Alert> */
    public function openSince(CarbonInterface $since, int $limit): Collection;

    public function closeAll(): int;
}
