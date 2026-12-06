<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Modules\Seo\Services\SeoService;

/** Summary numbers at the top of the SEO health report. */
class SeoHealthStats extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected ?string $pollingInterval = null;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $s = app(SeoService::class)->healthSummary();
        $average = $s['average'];

        return [
            Stat::make('Average SEO score', $average === null ? '—' : "{$average}/100")
                ->description("{$s['articles']} articles")
                ->color($average === null ? 'gray' : ($average < 50 ? 'danger' : ($average < 80 ? 'warning' : 'success'))),
            Stat::make('Poor score (below 50)', (string) $s['poor'])->color($s['poor'] > 0 ? 'danger' : 'success'),
            Stat::make('No focus keyword', (string) $s['missing_keyword'])->color($s['missing_keyword'] > 0 ? 'warning' : 'success'),
            Stat::make('No meta description', (string) $s['missing_description'])->description('and no excerpt')->color($s['missing_description'] > 0 ? 'warning' : 'success'),
            Stat::make('Image without alt text', (string) $s['missing_alt'])->color($s['missing_alt'] > 0 ? 'warning' : 'success'),
            Stat::make('Duplicate titles', (string) $s['duplicate_titles'])->color($s['duplicate_titles'] > 0 ? 'danger' : 'success'),
            Stat::make('Thin content', (string) $s['thin'])->description('fewer than 300 words')->color($s['thin'] > 0 ? 'warning' : 'success'),
        ];
    }
}
