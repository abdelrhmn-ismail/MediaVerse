<?php

declare(strict_types=1);

namespace Modules\Integrations\Filament\Pages;

use Modules\Integrations\Enums\IntegrationGroup;

class ContentSourcesIntegrations extends IntegrationsPage
{
    protected static ?int $navigationSort = 5;

    public static function group(): IntegrationGroup
    {
        return IntegrationGroup::ContentSources;
    }
}
