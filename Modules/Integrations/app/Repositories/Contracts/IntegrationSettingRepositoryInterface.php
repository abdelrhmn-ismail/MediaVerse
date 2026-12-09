<?php

declare(strict_types=1);

namespace Modules\Integrations\Repositories\Contracts;

use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Integrations\Models\IntegrationSetting;

/**
 * @extends RepositoryInterface<IntegrationSetting>
 */
interface IntegrationSettingRepositoryInterface extends RepositoryInterface
{
    /** @return array<string, IntegrationSetting> every saved integration, by key */
    public function allByKey(): array;

    public function findByKey(string $key): ?IntegrationSetting;

    /** The row of an integration, created empty when missing. */
    public function findOrNew(string $key): IntegrationSetting;
}
