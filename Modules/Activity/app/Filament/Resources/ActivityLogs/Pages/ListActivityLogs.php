<?php

declare(strict_types=1);

namespace Modules\Activity\Filament\Resources\ActivityLogs\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Activity\Filament\Resources\ActivityLogs\ActivityLogResource;

class ListActivityLogs extends ListRecords
{
    protected static string $resource = ActivityLogResource::class;
}
