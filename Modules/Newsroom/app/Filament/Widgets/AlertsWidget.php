<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Widgets;

use Filament\Widgets\Widget;
use Modules\Newsroom\Models\Alert;
use Modules\Newsroom\Repositories\Contracts\AlertRepositoryInterface;
use Modules\Newsroom\Services\AlertService;

/** Selected site: the smart alerts of the last 3 days that are not closed yet (hidden when there are none). */
class AlertsWidget extends Widget
{
    protected static bool $isDiscovered = false;

    protected static ?int $sort = -9;

    protected string $view = 'newsroom::filament.widgets.alerts';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return tenancy()->initialized && app(AlertService::class)->open(1)->isNotEmpty();
    }

    public function close(int $id): void
    {
        $alert = app(AlertRepositoryInterface::class)->find($id);

        if ($alert instanceof Alert) {
            app(AlertService::class)->close($alert);
        }
    }

    public function closeAll(): void
    {
        app(AlertService::class)->closeAll();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['alerts' => app(AlertService::class)->open()];
    }
}
