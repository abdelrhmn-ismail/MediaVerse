<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Modules\Analytics\Services\SiteReportService;
use Modules\Analytics\Support\Countries;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Geography: cities, of all countries or of the country picked in the widget. */
class CitiesWidget extends ReportTableWidget
{
    public string $report = 'cities';

    /** ISO code of the country, or null for every country. */
    public ?string $country = null;

    public function download(): StreamedResponse
    {
        return app(SiteReportService::class)->csv($this->report, $this->range(), $this->country);
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $reports = app(SiteReportService::class);
        $range = $this->range();

        $countries = collect($reports->table('countries', $range, 100)['rows'])
            ->mapWithKeys(fn (array $row) => [(string) $row['_code'] => trim(Countries::flag($row['_code']).' '.$row['name'])])
            ->all();

        return array_merge($this->viewData($reports->table($this->report, $range, $this->limit, $this->country)), [
            'title' => $this->country !== null && isset($countries[$this->country]) ? __('analytics.cities.in', ['country' => $countries[$this->country]]) : __('analytics.cities.heading'),
            'controlsView' => 'analytics::filament.widgets.partials.country-picker',
            'countries' => $countries,
        ]);
    }
}
