<?php

declare(strict_types=1);

namespace Modules\Sites\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Modules\Sites\Services\SiteSearchService;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * Search articles, categories and authors in every site at once.
 */
class SearchAllSites extends Page
{
    use TranslatedPage;

    protected static string $lang = 'sites.search_all_sites';

    protected static ?string $slug = 'search-all-sites';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlassCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Platform';

    protected static ?int $navigationSort = 5;

    protected string $view = 'sites::filament.search-all-sites';

    public string $q = '';

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['groups' => app(SiteSearchService::class)->search($this->q)];
    }
}
