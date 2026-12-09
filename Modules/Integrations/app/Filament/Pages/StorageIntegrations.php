<?php

declare(strict_types=1);

namespace Modules\Integrations\Filament\Pages;

use Modules\Integrations\Enums\IntegrationGroup;

class StorageIntegrations extends IntegrationsPage
{
    protected static ?int $navigationSort = 3;

    public static function group(): IntegrationGroup
    {
        return IntegrationGroup::Storage;
    }
}
