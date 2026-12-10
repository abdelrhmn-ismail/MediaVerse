<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Widgets;

use Filament\Widgets\Widget;
use Modules\Newsroom\Services\BriefService;

/** All sites: each site's morning brief in one line, with what needs attention (hidden when no site has one). */
class SitesBriefWidget extends Widget
{
    protected static bool $isDiscovered = false;

    protected static ?int $sort = -10;

    protected string $view = 'newsroom::filament.widgets.sites-brief';

    protected int|string|array $columnSpan = 'full';

    /** @var list<array<string, mixed>>|null read once per request */
    protected static ?array $sites = null;

    public static function canView(): bool
    {
        return ! tenancy()->initialized && static::sites() !== [];
    }

    /** @return list<array<string, mixed>> */
    protected static function sites(): array
    {
        return static::$sites ??= app(BriefService::class)->allSites();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['sites' => static::sites()];
    }
}
