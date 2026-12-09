<?php

declare(strict_types=1);

namespace Modules\Sites\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Modules\Sites\Services\PlatformHealthService;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * Read-only console: each site's database and files, and the platform's queue,
 * scheduler, GeoIP database, versions, disk and Cloudflare R2 storage. Super admins only.
 */
class PlatformHealth extends Page
{
    use TranslatedPage;

    protected static string $lang = 'sites.platform_health';

    protected static ?string $slug = 'platform-health';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    protected static string|UnitEnum|null $navigationGroup = 'Platform';

    protected static ?int $navigationSort = 90;

    protected string $view = 'sites::filament.platform-health';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $health = app(PlatformHealthService::class);

        return [
            'sites' => $health->sites(),
            'platform' => $health->platform(),
            'r2' => $health->r2(),
            'tables' => PlatformHealthService::SITE_TABLES,
            'heartbeatMax' => PlatformHealthService::HEARTBEAT_MAX_MINUTES,
            'geoipMaxAge' => PlatformHealthService::GEOIP_MAX_AGE_DAYS,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh')
                ->label(__('sites.platform_health.refresh'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->action(fn () => null),
        ];
    }
}
