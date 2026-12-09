<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Modules\Seo\Services\SeoOverviewService;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * Platform admin: the SEO state of every site side by side (score, missing meta, 404s,
 * redirects, indexing, IndexNow), each linking into that site's SEO tools.
 */
class SeoOverview extends Page
{
    use TranslatedPage;

    protected static string $lang = 'seo.seo_overview';

    protected static ?string $slug = 'seo-overview';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlassCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Platform';

    protected static ?int $navigationSort = 20;

    protected string $view = 'seo::filament.seo-overview';

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return [
            'sites' => app(SeoOverviewService::class)->sites(),
            'notFoundDays' => SeoOverviewService::NOT_FOUND_DAYS,
        ];
    }
}
