<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Resources\NotFoundLogs\Pages;

use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Modules\Seo\Filament\Resources\NotFoundLogs\NotFoundLogResource;

class ListNotFoundLogs extends ListRecords
{
    protected static string $resource = NotFoundLogResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        $days = (int) config('seo.not_found.retention_days', 90);

        return __('seo.list_not_found_logs.subheading', ['days' => $days]);
    }
}
