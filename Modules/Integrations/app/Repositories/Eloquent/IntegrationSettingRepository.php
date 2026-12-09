<?php

declare(strict_types=1);

namespace Modules\Integrations\Repositories\Eloquent;

use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Integrations\Models\IntegrationSetting;
use Modules\Integrations\Repositories\Contracts\IntegrationSettingRepositoryInterface;

/**
 * @extends BaseRepository<IntegrationSetting>
 */
class IntegrationSettingRepository extends BaseRepository implements IntegrationSettingRepositoryInterface
{
    protected string $model = IntegrationSetting::class;

    public function allByKey(): array
    {
        return $this->query()->get()->keyBy('key')->all();
    }

    public function findByKey(string $key): ?IntegrationSetting
    {
        return $this->query()->where('key', $key)->first();
    }

    public function findOrNew(string $key): IntegrationSetting
    {
        return $this->query()->firstOrNew(['key' => $key]);
    }
}
