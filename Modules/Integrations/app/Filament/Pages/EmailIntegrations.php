<?php

declare(strict_types=1);

namespace Modules\Integrations\Filament\Pages;

use Modules\Integrations\Enums\IntegrationGroup;

class EmailIntegrations extends IntegrationsPage
{
    protected static ?int $navigationSort = 4;

    public static function group(): IntegrationGroup
    {
        return IntegrationGroup::Email;
    }
}
