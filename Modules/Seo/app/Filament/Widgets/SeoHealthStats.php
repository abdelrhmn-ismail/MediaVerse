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
            Stat::make(__('seo.seo_health_stats.average'), $average === null ? '—' : "{$average}/100")
                ->description(trans_choice('seo.seo_health_stats.articles', (int) $s['articles'], ['count' => $s['articles']]))
                ->color($average === null ? 'gray' : ($average < 50 ? 'danger' : ($average < 80 ? 'warning' : 'success'))),
            Stat::make(__('seo.seo_health_stats.poor'), (string) $s['poor'])->color($s['poor'] > 0 ? 'danger' : 'success'),
            Stat::make(__('seo.seo_health_stats.keyword'), (string) $s['missing_keyword'])->color($s['missing_keyword'] > 0 ? 'warning' : 'success'),
            Stat::make(__('seo.seo_health_stats.description'), (string) $s['missing_description'])->description(__('seo.seo_health_stats.no_excerpt'))->color($s['missing_description'] > 0 ? 'warning' : 'success'),
            Stat::make(__('seo.seo_health_stats.alt'), (string) $s['missing_alt'])->color($s['missing_alt'] > 0 ? 'warning' : 'success'),
            Stat::make(__('seo.seo_health_stats.duplicate'), (string) $s['duplicate_titles'])->color($s['duplicate_titles'] > 0 ? 'danger' : 'success'),
            Stat::make(__('seo.seo_health_stats.thin'), (string) $s['thin'])->description(__('seo.seo_health_stats.fewer_than_300_words'))->color($s['thin'] > 0 ? 'warning' : 'success'),
        ];
    }
}
