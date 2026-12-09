<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Analytics\Data\DateRange;
use Modules\Analytics\Enums\EventType;
use Modules\Analytics\Enums\SourceType;
use Modules\Analytics\Support\Label;
use Modules\Analytics\Repositories\Contracts\ReportRepositoryInterface;
use Modules\Analytics\Support\Countries;
use Modules\Analytics\Support\EngagementBuckets;
use Modules\Analytics\Support\Format;
use Modules\Analytics\Support\ReportCache;
use Modules\Core\Support\CsvExport;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Every report of one site's Analytics section (tenancy initialized), for any date range,
 * with the previous period for comparison. Reads the daily roll-ups only (today's roll-up is
 * refreshed on demand, see RollupService::refreshToday()); results are cached per site.
 *
 * Tables share one shape, used both on screen and for the CSV export:
 *   ['columns' => [key => ['label' => ..., 'type' => text|path|count|percent|duration|decimal|change, ...]], 'rows' => [...]]
 * Row keys starting with "_" are display helpers (country code for the flag, ...), not columns.
 */
class SiteReportService
{
    /** Visit reports: report => [dimension, name column label, list title]. */
    public const VISIT_REPORTS = [
        'source_types' => ['source_type', 'Source', 'Source types'],
        'referrers' => ['referrer_host', 'Website', 'Referring websites'],
        'search_engines' => ['search_engine', 'Search engine', 'Search engines'],
        'social_networks' => ['social_network', 'Network', 'Social networks'],
        'ai_assistants' => ['ai_assistant', 'AI assistant', 'AI assistants'],
        'news' => ['news_source', 'Source', 'Google News / Discover'],
        'campaigns' => ['utm', 'Source / medium / campaign', 'UTM campaigns'],
        'utm_sources' => ['utm_source', 'UTM source', 'UTM sources'],
        'utm_mediums' => ['utm_medium', 'UTM medium', 'UTM mediums'],
        'countries' => ['country', 'Country', 'Countries'],
        'cities' => ['country_city', 'City', 'Cities'],
        'devices' => ['device_type', 'Device', 'Devices'],
        'browsers' => ['browser', 'Browser', 'Browsers'],
        'operating_systems' => ['os', 'Operating system', 'Operating systems'],
        'screen_sizes' => ['screen_size', 'Screen size', 'Screen sizes'],
        'screens' => ['screen', 'Resolution', 'Screen resolutions'],
        'languages' => ['language', 'Language', 'Languages'],
        'entry_pages' => ['landing_page', 'Entry page', 'Entry pages'],
        'exit_pages' => ['exit_page', 'Exit page', 'Exit pages'],
        'hours' => ['hour', 'Hour', 'Visits by hour'],
    ];

    /** Page reports: report => [dimension, name column label, list title]. */
    public const PAGE_REPORTS = [
        'pages' => ['page', 'Page', 'Pages'],
        'articles' => ['article', 'Article', 'Articles'],
        'article_categories' => ['article_category', 'Category', 'Time per category'],
        'article_authors' => ['article_author', 'Author', 'Time per author'],
    ];

    /** The other reports: report => title. */
    public const OTHER_REPORTS = [
        'daily' => 'Day by day',
        'time_buckets' => 'Engaged time buckets',
        'scroll_depth' => 'Scroll depth per article',
        'next_pages' => 'Next page visited',
        'search_terms' => 'Internal search terms',
        'searches_no_results' => 'Searches with no results',
        'heatmap' => 'Visits by weekday and hour',
        'rising_articles' => 'Rising articles',
        'goals' => 'Goals',
        'goals_by_source' => 'Goals per source',
        'goals_by_article' => 'Goals per article',
        'article_sources' => 'Article sources',
        'article_countries' => 'Article countries',
        'sites' => 'All sites side by side', // platform admin only: AnalyticsReportService::sitesCsv()
    ];

    public const WEEKDAYS = [2 => 'Monday', 3 => 'Tuesday', 4 => 'Wednesday', 5 => 'Thursday', 6 => 'Friday', 7 => 'Saturday', 1 => 'Sunday'];

    public function __construct(
        protected ReportRepositoryInterface $reports,
        protected RollupService $rollup,
    ) {
    }

    /** Every report, report => title (for the export menus). @return array<string, string> */
    public static function titles(): array
    {
        return array_map(fn (array $report) => $report[2], self::VISIT_REPORTS)
            + array_map(fn (array $report) => $report[2], self::PAGE_REPORTS)
            + self::OTHER_REPORTS;
    }

    public static function title(string $report): string
    {
        return self::titles()[$report] ?? Str::headline($report);
    }

    /**
     * Headline numbers of the range (and the previous period when comparing), plus a series for the chart:
     * by day, or by hour for a one-day range.
     *
     * @return array{current: array<string, int|float>, previous: ?array<string, int|float>, labels: list<string>, series: array<string, list<int>>, previousSeries: array<string, list<int>>}
     */
    public function overview(DateRange $range): array
    {
        $this->prepare($range);

        return ReportCache::remember('overview|'.$range->key(), function () use ($range): array {
            $previous = $range->previous();
            [$labels, $series] = $this->series($range);
            [, $previousSeries] = $range->compare ? $this->series($previous) : [[], []];

            return [
                'current' => $this->kpis($this->reports->sum('total', $range->from, $range->to)),
                'previous' => $range->compare ? $this->kpis($this->reports->sum('total', $previous->from, $previous->to)) : null,
                'labels' => $labels,
                'series' => $series,
                'previousSeries' => $previousSeries,
            ];
        });
    }

    /**
     * Engaged time: average and median per visit and per page view, and the bucket split.
     *
     * @return array{current: array<string, mixed>, previous: ?array<string, mixed>}
     */
    public function timeOnSite(DateRange $range): array
    {
        $this->prepare($range);

        return ReportCache::remember('time|'.$range->key(), function () use ($range): array {
            $summary = function (DateRange $period): array {
                $visits = $this->reports->sum('total', $period->from, $period->to);
                $pages = $this->reports->sum('page_total', $period->from, $period->to);

                return [
                    'avg_visit' => $visits['visits'] > 0 ? (int) round($visits['engaged_seconds'] / $visits['visits']) : 0,
                    'median_visit' => EngagementBuckets::median($visits),
                    'avg_page' => $pages['page_views'] > 0 ? (int) round($pages['engaged_seconds'] / $pages['page_views']) : 0,
                    'median_page' => EngagementBuckets::median($pages),
                    'visit_buckets' => EngagementBuckets::distribution($visits),
                    'page_buckets' => EngagementBuckets::distribution($pages),
                    'scroll' => array_map(fn (int $level) => EngagementBuckets::scrollRate($pages, $level), array_combine(array_keys(EngagementBuckets::SCROLL), array_keys(EngagementBuckets::SCROLL))),
                ];
            };

            return [
                'current' => $summary($range),
                'previous' => $range->compare ? $summary($range->previous()) : null,
            ];
        });
    }

    /**
     * Visits per weekday and hour, as the average per day of that weekday, and the best hours to publish.
     *
     * @return array{grid: array<int, array<int, float>>, max: float, best: list<array{weekday: string, hour: int, visits: float}>, bestHours: list<array{hour: int, visits: float}>}
     */
    public function heatmap(DateRange $range): array
    {
        $this->prepare($range);

        return ReportCache::remember('heatmap|'.$range->key(), function () use ($range): array {
            // How many Mondays, Tuesdays, ... the range has (1 = Sunday, as MySQL's DAYOFWEEK()).
            $weekdayCounts = array_fill(1, 7, 0);

            foreach ($range->dates() as $date) {
                $weekdayCounts[$date->dayOfWeek + 1]++;
            }

            $grid = [];

            foreach (array_keys(self::WEEKDAYS) as $weekday) {
                $grid[$weekday] = array_fill(0, 24, 0.0);
            }

            $hourTotals = array_fill(0, 24, 0);

            foreach ($this->reports->heatmap($range->from, $range->to) as $cell) {
                $weekday = (int) $cell->weekday;
                $hour = (int) $cell->hour;

                if (isset($grid[$weekday]) && $hour >= 0 && $hour < 24) {
                    $grid[$weekday][$hour] = round((int) $cell->visits / max(1, $weekdayCounts[$weekday]), 1);
                    $hourTotals[$hour] += (int) $cell->visits;
                }
            }

            $cells = [];

            foreach ($grid as $weekday => $hours) {
                foreach ($hours as $hour => $visits) {
                    $cells[] = ['weekday' => self::WEEKDAYS[$weekday], 'hour' => $hour, 'visits' => $visits];
                }
            }

            usort($cells, fn (array $a, array $b) => $b['visits'] <=> $a['visits']);
            arsort($hourTotals);
            $days = max(1, $range->days());

            return [
                'grid' => $grid,
                'max' => (float) max(0.0, ...array_map(fn (array $hours) => max($hours), $grid)),
                'best' => array_values(array_filter(array_slice($cells, 0, 5), fn (array $cell) => $cell['visits'] > 0)),
                'bestHours' => collect($hourTotals)->filter()->take(3)->map(fn (int $visits, int $hour) => ['hour' => $hour, 'visits' => round($visits / $days, 1)])->values()->all(),
            ];
        });
    }

    /**
     * Goals: events, converting visits and conversion rate per goal, with the previous period.
     *
     * @return array<string, array{label: string, events: int, visits: int, rate: float, previous: ?array{events: int, visits: int, rate: float}}>
     */
    public function goals(DateRange $range): array
    {
        $this->prepare($range);

        return ReportCache::remember('goals|'.$range->key(), function () use ($range): array {
            $summary = function (DateRange $period): array {
                $visits = $this->reports->sum('total', $period->from, $period->to)['visits'];
                $totals = $this->reports->goalTotals($period->from, $period->to)->keyBy('goal');

                return collect(EventType::goals())->mapWithKeys(function (EventType $goal) use ($totals, $visits): array {
                    $row = $totals->get($goal->value);
                    $converting = (int) ($row->visits ?? 0);

                    return [$goal->value => ['events' => (int) ($row->events ?? 0), 'visits' => $converting, 'rate' => $this->rate($converting, $visits, 2)]];
                })->all();
            };

            $current = $summary($range);
            $previous = $range->compare ? $summary($range->previous()) : null;

            return collect(EventType::goals())->mapWithKeys(fn (EventType $goal) => [$goal->value => [
                'label' => $goal->getLabel(),
                ...$current[$goal->value],
                'previous' => $previous[$goal->value] ?? null,
            ]])->all();
        });
    }

    /**
     * Countries with their position on the world map.
     *
     * @return list<array{code: string, name: string, flag: string, visits: int, x: ?float, y: ?float}>
     */
    public function map(DateRange $range, int $width = 1000, int $height = 470): array
    {
        $this->prepare($range);

        return ReportCache::remember("map|{$width}x{$height}|".$range->key(), function () use ($range, $width, $height): array {
            return $this->reports->top('country', $range->from, $range->to, 250, 'visits')
                ->map(function (object $row) use ($width, $height): array {
                    $point = Countries::point((string) $row->value, $width, $height);

                    return [
                        'code' => (string) $row->value,
                        'name' => (string) ($row->label ?: $row->value),
                        'flag' => Countries::flag((string) $row->value),
                        'visits' => (int) $row->visits,
                        'x' => $point[0] ?? null,
                        'y' => $point[1] ?? null,
                    ];
                })
                ->values()
                ->all();
        });
    }

    /**
     * The articles read in the range, most read first: id => title (for the article picker).
     *
     * @return array<string, string>
     */
    public function articleOptions(DateRange $range, int $limit = 100): array
    {
        $this->prepare($range);

        return ReportCache::remember("article-options|{$limit}|".$range->key(), fn (): array => $this->reports
            ->top('article', $range->from, $range->to, $limit)
            ->mapWithKeys(fn (object $row) => [(string) $row->value => (string) ($row->label ?: '#'.$row->value)])
            ->all());
    }

    /**
     * One article over time: totals with the previous period and a day-by-day series.
     *
     * @return array{totals: array<string, int|float>, previous: ?array<string, int|float>, labels: list<string>, views: list<int>, visitors: list<int>}
     */
    public function article(string $articleId, DateRange $range): array
    {
        $this->prepare($range);

        return ReportCache::remember("article|{$articleId}|".$range->key(), function () use ($articleId, $range): array {
            $totals = function (DateRange $period) use ($articleId): array {
                $row = $this->reports->forValues('article', [$articleId], $period->from, $period->to)->get($articleId);
                $row = $row !== null ? EngagementBuckets::toArray($row) : [];
                $views = (int) ($row['page_views'] ?? 0);

                return [
                    'page_views' => $views,
                    'visitors' => (int) ($row['visitors'] ?? 0),
                    'avg_engaged_seconds' => $views > 0 ? (int) round(($row['engaged_seconds'] ?? 0) / $views) : 0,
                    'read_75' => EngagementBuckets::scrollRate($row, 75),
                ];
            };

            $byDate = $this->reports->itemSeries('article', $articleId, $range->from, $range->to)
                ->keyBy(fn ($row) => CarbonImmutable::parse($row->date)->toDateString());
            $labels = [];
            $views = [];
            $visitors = [];

            foreach ($range->dates() as $date) {
                $row = $byDate->get($date->toDateString());
                $labels[] = $date->format('M j');
                $views[] = (int) ($row->page_views ?? 0);
                $visitors[] = (int) ($row->visitors ?? 0);
            }

            return [
                'totals' => $totals($range),
                'previous' => $range->compare ? $totals($range->previous()) : null,
                'labels' => $labels,
                'views' => $views,
                'visitors' => $visitors,
            ];
        });
    }

    /**
     * Who is on the site right now (raw visits of the last minutes, never cached).
     *
     * @return array{now: int, halfHour: int, pages: list<array<string, mixed>>, sources: list<array<string, mixed>>, countries: list<array<string, mixed>>, devices: list<array<string, mixed>>}
     */
    public function realtime(int $minutes = 5): array
    {
        $since = now()->subMinutes($minutes);
        $list = fn (string $dimension) => $this->reports->activeBreakdown($since, $dimension)
            ->map(fn (object $row) => [
                'name' => $this->displayName($dimension === 'source_type' ? 'source_type' : $dimension, (string) $row->value, $row->label),
                'flag' => $dimension === 'country' ? Countries::flag((string) $row->value) : '',
                'visitors' => (int) $row->visitors,
            ])
            ->values()
            ->all();

        return [
            'now' => $this->reports->activeVisitors($since),
            'halfHour' => $this->reports->activeVisitors(now()->subMinutes(30)),
            'pages' => $this->reports->activePages($since, 10)->map(fn (object $row) => ['path' => (string) $row->path, 'title' => (string) ($row->title ?: $row->path), 'views' => (int) $row->views])->values()->all(),
            'sources' => $list('source_type'),
            'countries' => $list('country'),
            'devices' => $list('device_type'),
        ];
    }

    /**
     * A table report (see the class comment for its shape).
     *
     * @param  string|null  $param  cities: country code; article_sources / article_countries: article id
     * @return array{columns: array<string, array<string, mixed>>, rows: list<array<string, mixed>>}
     */
    public function table(string $report, DateRange $range, int $limit = 10, ?string $param = null): array
    {
        $this->prepare($range);

        return ReportCache::remember("table|{$report}|{$param}|{$limit}|".$range->key(), fn (): array => match (true) {
            isset(self::VISIT_REPORTS[$report]) => $this->visitTable($report, $range, $limit, $param),
            isset(self::PAGE_REPORTS[$report]) => $this->pageTable($report, $range, $limit),
            $report === 'daily' => $this->dailyTable($range),
            $report === 'time_buckets' => $this->timeBucketsTable($range),
            $report === 'scroll_depth' => $this->scrollTable($range, $limit),
            $report === 'next_pages' => $this->nextPagesTable($range, $limit, $param),
            $report === 'search_terms', $report === 'searches_no_results' => $this->searchTable($range, $limit, $report === 'searches_no_results'),
            $report === 'heatmap' => $this->heatmapTable($range),
            $report === 'rising_articles' => $this->risingTable($range, $limit),
            $report === 'goals' => $this->goalsTable($range),
            $report === 'goals_by_source' => $this->goalsBySourceTable($range, $limit),
            $report === 'goals_by_article' => $this->goalsByArticleTable($range, $limit),
            $report === 'article_sources' => $this->articleSplitTable('article_source', 'Source', $range, $limit, (string) $param),
            $report === 'article_countries' => $this->articleSplitTable('article_country', 'Country', $range, $limit, (string) $param),
            default => ['columns' => [], 'rows' => []],
        });
    }

    /** A report as a CSV download (every row, raw numbers; durations in seconds). */
    public function csv(string $report, DateRange $range, ?string $param = null): StreamedResponse
    {
        $table = $this->table($report, $range, 5000, $param);
        $columns = $table['columns'];

        $rows = array_map(fn (array $row) => array_map(fn (string $key) => $row[$key] ?? '', array_keys($columns)), $table['rows']);
        $headers = array_map(fn (array $column) => $column['label'].($column['type'] === 'duration' ? ' (seconds)' : ($column['type'] === 'percent' || $column['type'] === 'change' ? ' (%)' : '')), array_values($columns));

        $site = tenant()?->getTenantKey() ?? 'site';

        return CsvExport::stream("analytics-{$site}-{$report}-{$range->from->toDateString()}-{$range->to->toDateString()}.csv", $rows, $headers);
    }

    /** Refresh today's roll-up when the range shows today. */
    protected function prepare(DateRange $range): void
    {
        if ($range->includesToday()) {
            $this->rollup->refreshToday();
        }
    }

    /**
     * @param  array<string, int>  $sum  summed "total" row
     * @return array<string, int|float>
     */
    protected function kpis(array $sum): array
    {
        $visits = $sum['visits'];

        return [
            'visitors' => $sum['visitors'],
            'new_visitors' => $sum['new_visitors'],
            'returning_visitors' => max(0, $sum['visitors'] - $sum['new_visitors']),
            'visits' => $visits,
            'page_views' => $sum['page_views'],
            'pages_per_visit' => $visits > 0 ? round($sum['page_views'] / $visits, 2) : 0.0,
            'avg_engaged_seconds' => $visits > 0 ? (int) round($sum['engaged_seconds'] / $visits) : 0,
            'median_engaged_seconds' => EngagementBuckets::median($sum),
            'bounce_rate' => $this->rate($sum['bounces'], $visits),
            'engagement_rate' => $visits > 0 ? round(100 - $sum['bounces'] / $visits * 100, 1) : 0.0,
        ];
    }

    /**
     * Chart series of a range: one point per day, or per hour for a single day.
     *
     * @return array{0: list<string>, 1: array<string, list<int>>}
     */
    protected function series(DateRange $range): array
    {
        if ($range->days() === 1) {
            $hours = $this->reports->top('hour', $range->from, $range->to, 24, 'visits')->keyBy(fn ($row) => (int) $row->value);
            $series = ['visitors' => [], 'visits' => [], 'page_views' => []];

            for ($hour = 0; $hour < 24; $hour++) {
                foreach (array_keys($series) as $metric) {
                    $series[$metric][] = (int) ($hours->get($hour)->{$metric} ?? 0);
                }
            }

            return [array_map(fn (int $hour) => sprintf('%02d:00', $hour), range(0, 23)), $series];
        }

        $byDate = $this->reports->totalsSeries($range->from, $range->to)->keyBy(fn ($row) => CarbonImmutable::parse($row->date)->toDateString());
        $labels = [];
        $series = ['visitors' => [], 'visits' => [], 'page_views' => []];

        foreach ($range->dates() as $date) {
            $row = $byDate->get($date->toDateString());
            $labels[] = $date->format('M j');

            foreach (array_keys($series) as $metric) {
                $series[$metric][] = (int) ($row->{$metric} ?? 0);
            }
        }

        return [$labels, $series];
    }

    /** @return array{columns: array<string, array<string, mixed>>, rows: list<array<string, mixed>>} */
    protected function visitTable(string $report, DateRange $range, int $limit, ?string $param): array
    {
        [$dimension, $nameLabel] = self::VISIT_REPORTS[$report];
        $country = $report === 'cities' && $param !== null && preg_match('/^[A-Za-z]{2}$/', $param) ? strtoupper($param) : null;

        $rows = $country !== null
            ? $this->reports->topWithPrefix($dimension, $country.'|', $range->from, $range->to, $limit, 'visits')
            : $this->reports->top($dimension, $range->from, $range->to, $limit, 'visits');

        if ($report === 'hours') {
            $rows = $rows->sortBy(fn ($row) => (int) $row->value)->values();
        }

        $totalVisits = max(1, $this->reports->sum('total', $range->from, $range->to)['visits']);
        $previous = $range->compare ? $this->previousOf($dimension, $rows, $range) : collect();

        $columns = [
            'name' => ['label' => $nameLabel, 'type' => in_array($dimension, ['landing_page', 'exit_page'], true) ? 'path' : ($dimension === 'country' ? 'country' : 'text')],
            'visits' => ['label' => 'Visits', 'type' => 'count', 'bar' => true],
            'share' => ['label' => 'Share', 'type' => 'percent'],
            'visitors' => ['label' => 'Visitors', 'type' => 'count'],
            'pages_per_visit' => ['label' => 'Pages / visit', 'type' => 'decimal'],
            'avg_engaged' => ['label' => 'Avg. engaged', 'type' => 'duration'],
            'bounce_rate' => ['label' => 'Bounce rate', 'type' => 'percent'],
        ];

        if ($range->compare) {
            $columns['change'] = ['label' => 'Change', 'type' => 'change'];
        }

        return ['columns' => $columns, 'rows' => $rows->map(function (object $row) use ($dimension, $totalVisits, $previous, $range): array {
            $visits = (int) $row->visits;
            $value = (string) $row->value;

            return [
                'name' => $this->displayName($dimension, $value, $row->label),
                'visits' => $visits,
                'share' => $this->rate($visits, $totalVisits),
                'visitors' => (int) $row->visitors,
                'pages_per_visit' => $visits > 0 ? round((int) $row->page_views / $visits, 2) : 0.0,
                'avg_engaged' => $visits > 0 ? (int) round((int) $row->engaged_seconds / $visits) : 0,
                'bounce_rate' => $this->rate((int) $row->bounces, $visits),
                'change' => $range->compare ? Format::change($visits, (int) ($previous->get($value)->visits ?? 0)) : null,
                '_code' => $dimension === 'country' ? $value : ($dimension === 'country_city' ? Str::before($value, '|') : null),
                '_value' => $value,
            ];
        })->values()->all()];
    }

    /** @return array{columns: array<string, array<string, mixed>>, rows: list<array<string, mixed>>} */
    protected function pageTable(string $report, DateRange $range, int $limit): array
    {
        [$dimension, $nameLabel] = self::PAGE_REPORTS[$report];
        $rows = $this->reports->top($dimension, $range->from, $range->to, $limit, 'page_views');
        $previous = $range->compare ? $this->previousOf($dimension, $rows, $range) : collect();
        $isArticle = $dimension === 'article';
        $totalViews = max(1, $this->reports->sum($dimension === 'page' ? 'page_total' : $dimension, $range->from, $range->to)['page_views']);

        // Main source and country of each article.
        [$sources, $countries] = $isArticle ? [$this->mainSplit('article_source', $range), $this->mainSplit('article_country', $range)] : [[], []];

        $columns = ['name' => ['label' => $nameLabel, 'type' => 'text', 'sub' => $dimension === 'page' ? 'path' : null]];

        if ($dimension === 'page') {
            $columns['path'] = ['label' => 'Path', 'type' => 'path', 'hidden' => true];
        }

        $columns += [
            'page_views' => ['label' => 'Views', 'type' => 'count', 'bar' => true],
            'share' => ['label' => 'Share', 'type' => 'percent'],
            'visitors' => ['label' => 'Visitors', 'type' => 'count'],
            'avg_engaged' => ['label' => 'Avg. engaged', 'type' => 'duration'],
            'median_engaged' => ['label' => 'Median', 'type' => 'duration'],
        ];

        if ($dimension === 'page' || $isArticle) {
            $columns['read_75'] = ['label' => 'Read 75%', 'type' => 'percent'];
        }

        if ($isArticle) {
            $columns['main_source'] = ['label' => 'Main source', 'type' => 'text'];
            $columns['main_country'] = ['label' => 'Main country', 'type' => 'text'];
        }

        if ($range->compare) {
            $columns['change'] = ['label' => 'Change', 'type' => 'change'];
        }

        return ['columns' => $columns, 'rows' => $rows->map(function (object $row) use ($dimension, $previous, $range, $sources, $countries, $totalViews): array {
            $views = (int) $row->page_views;
            $value = (string) $row->value;

            return [
                'name' => (string) ($row->label ?: $value),
                'path' => $dimension === 'page' ? $value : null,
                'page_views' => $views,
                'share' => $this->rate($views, $totalViews),
                'visitors' => (int) $row->visitors,
                'avg_engaged' => $views > 0 ? (int) round((int) $row->engaged_seconds / $views) : 0,
                'median_engaged' => EngagementBuckets::median($row),
                'read_75' => EngagementBuckets::scrollRate($row, 75),
                'main_source' => $sources[$value] ?? null,
                'main_country' => $countries[$value] ?? null,
                'change' => $range->compare ? Format::change($views, (int) ($previous->get($value)->page_views ?? 0)) : null,
                '_value' => $value,
            ];
        })->values()->all()];
    }

    /** @return array{columns: array<string, array<string, mixed>>, rows: list<array<string, mixed>>} */
    protected function dailyTable(DateRange $range): array
    {
        $byDate = $this->reports->totalsSeries($range->from, $range->to)->keyBy(fn ($row) => CarbonImmutable::parse($row->date)->toDateString());

        return [
            'columns' => [
                'date' => ['label' => 'Date', 'type' => 'text'],
                'visitors' => ['label' => 'Visitors', 'type' => 'count'],
                'new_visitors' => ['label' => 'New visitors', 'type' => 'count'],
                'visits' => ['label' => 'Visits', 'type' => 'count', 'bar' => true],
                'page_views' => ['label' => 'Page views', 'type' => 'count'],
                'pages_per_visit' => ['label' => 'Pages / visit', 'type' => 'decimal'],
                'avg_engaged' => ['label' => 'Avg. engaged', 'type' => 'duration'],
                'bounce_rate' => ['label' => 'Bounce rate', 'type' => 'percent'],
            ],
            'rows' => array_map(function (CarbonImmutable $date) use ($byDate): array {
                $row = $byDate->get($date->toDateString());
                $visits = (int) ($row->visits ?? 0);

                return [
                    'date' => $date->toDateString(),
                    'visitors' => (int) ($row->visitors ?? 0),
                    'new_visitors' => (int) ($row->new_visitors ?? 0),
                    'visits' => $visits,
                    'page_views' => (int) ($row->page_views ?? 0),
                    'pages_per_visit' => $visits > 0 ? round((int) $row->page_views / $visits, 2) : 0.0,
                    'avg_engaged' => $visits > 0 ? (int) round((int) $row->engaged_seconds / $visits) : 0,
                    'bounce_rate' => $this->rate((int) ($row->bounces ?? 0), $visits),
                ];
            }, array_reverse($range->dates())),
        ];
    }

    /** @return array{columns: array<string, array<string, mixed>>, rows: list<array<string, mixed>>} */
    protected function timeBucketsTable(DateRange $range): array
    {
        $visits = EngagementBuckets::distribution($this->reports->sum('total', $range->from, $range->to));
        $pages = EngagementBuckets::distribution($this->reports->sum('page_total', $range->from, $range->to));
        $totalVisits = max(1, array_sum($visits));
        $totalPages = max(1, array_sum($pages));

        return [
            'columns' => [
                'name' => ['label' => 'Engaged time', 'type' => 'text'],
                'visits' => ['label' => 'Visits', 'type' => 'count', 'bar' => true],
                'visit_share' => ['label' => 'Share of visits', 'type' => 'percent'],
                'page_views' => ['label' => 'Page views', 'type' => 'count'],
                'page_share' => ['label' => 'Share of page views', 'type' => 'percent'],
            ],
            'rows' => array_map(fn (string $label) => [
                'name' => Label::of($label),
                'visits' => $visits[$label],
                'visit_share' => $this->rate($visits[$label], $totalVisits),
                'page_views' => $pages[$label],
                'page_share' => $this->rate($pages[$label], $totalPages),
            ], array_keys($visits)),
        ];
    }

    /** @return array{columns: array<string, array<string, mixed>>, rows: list<array<string, mixed>>} */
    protected function scrollTable(DateRange $range, int $limit): array
    {
        $columns = [
            'name' => ['label' => 'Article', 'type' => 'text'],
            'page_views' => ['label' => 'Views', 'type' => 'count', 'bar' => true],
        ];

        foreach (array_keys(EngagementBuckets::SCROLL) as $level) {
            $columns["scroll_{$level}"] = ['label' => "Read {$level}%", 'type' => 'percent'];
        }

        return ['columns' => $columns, 'rows' => $this->reports->top('article', $range->from, $range->to, $limit)
            ->map(function (object $row): array {
                $cells = ['name' => (string) ($row->label ?: '#'.$row->value), 'page_views' => (int) $row->page_views];

                foreach (array_keys(EngagementBuckets::SCROLL) as $level) {
                    $cells["scroll_{$level}"] = EngagementBuckets::scrollRate($row, $level);
                }

                return $cells + ['_value' => (string) $row->value];
            })->values()->all()];
    }

    /** @return array{columns: array<string, array<string, mixed>>, rows: list<array<string, mixed>>} */
    protected function nextPagesTable(DateRange $range, int $limit, ?string $fromPath): array
    {
        $rows = $fromPath !== null && $fromPath !== ''
            ? $this->reports->topWithPrefix('next_page', $fromPath.ReportRepositoryInterface::NEXT_PAGE_SEPARATOR, $range->from, $range->to, $limit)
            : $this->reports->top('next_page', $range->from, $range->to, $limit);

        return [
            'columns' => [
                'from' => ['label' => 'From page', 'type' => 'path'],
                'to' => ['label' => 'Next page', 'type' => 'path'],
                'page_views' => ['label' => 'Times', 'type' => 'count', 'bar' => true],
            ],
            'rows' => $rows->map(function (object $row): array {
                [$from, $to] = array_pad(explode(ReportRepositoryInterface::NEXT_PAGE_SEPARATOR, (string) $row->value, 2), 2, '');

                return ['from' => $from, 'to' => $to, 'page_views' => (int) $row->page_views];
            })->values()->all(),
        ];
    }

    /** @return array{columns: array<string, array<string, mixed>>, rows: list<array<string, mixed>>} */
    protected function searchTable(DateRange $range, int $limit, bool $withoutResultsOnly): array
    {
        $columns = [
            'term' => ['label' => 'Search term', 'type' => 'text'],
            'searches' => ['label' => 'Searches', 'type' => 'count', 'bar' => ! $withoutResultsOnly],
            'zero_result_searches' => ['label' => 'With no results', 'type' => 'count', 'bar' => $withoutResultsOnly],
            'visitors' => ['label' => 'Visitors', 'type' => 'count'],
            'avg_results' => ['label' => 'Avg. results', 'type' => 'decimal'],
        ];

        return ['columns' => $columns, 'rows' => $this->reports->searchTerms($range->from, $range->to, $limit, $withoutResultsOnly)
            ->map(fn (object $row) => [
                'term' => (string) $row->term,
                'searches' => (int) $row->searches,
                'zero_result_searches' => (int) $row->zero_result_searches,
                'visitors' => (int) $row->visitors,
                'avg_results' => (int) $row->searches > 0 ? round((int) $row->results / (int) $row->searches, 1) : 0.0,
            ])->values()->all()];
    }

    /** @return array{columns: array<string, array<string, mixed>>, rows: list<array<string, mixed>>} */
    protected function heatmapTable(DateRange $range): array
    {
        $heatmap = $this->heatmap($range);
        $rows = [];

        foreach ($heatmap['grid'] as $weekday => $hours) {
            foreach ($hours as $hour => $visits) {
                $rows[] = ['weekday' => self::WEEKDAYS[$weekday], 'hour' => sprintf('%02d:00', $hour), 'visits' => $visits];
            }
        }

        return [
            'columns' => [
                'weekday' => ['label' => 'Weekday', 'type' => 'text'],
                'hour' => ['label' => 'Hour ('.config('app.timezone').')', 'type' => 'text'],
                'visits' => ['label' => 'Avg. visits per day', 'type' => 'decimal'],
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Articles gaining the most views against the previous period (new articles count from zero).
     *
     * @return array{columns: array<string, array<string, mixed>>, rows: list<array<string, mixed>>}
     */
    protected function risingTable(DateRange $range, int $limit): array
    {
        $current = $this->reports->top('article', $range->from, $range->to, 200);
        $previous = $this->previousOf('article', $current, $range);

        $rows = $current->map(function (object $row) use ($previous): array {
            $now = (int) $row->page_views;
            $before = (int) ($previous->get((string) $row->value)->page_views ?? 0);

            return [
                'name' => (string) ($row->label ?: '#'.$row->value),
                'page_views' => $now,
                'previous_views' => $before,
                'gain' => $now - $before,
                'change' => Format::change($now, $before),
                '_value' => (string) $row->value,
            ];
        })->filter(fn (array $row) => $row['gain'] > 0)->sortByDesc('gain')->take($limit)->values()->all();

        return [
            'columns' => [
                'name' => ['label' => 'Article', 'type' => 'text'],
                'page_views' => ['label' => 'Views', 'type' => 'count'],
                'previous_views' => ['label' => 'Previous period', 'type' => 'count'],
                'gain' => ['label' => 'Gain', 'type' => 'count', 'bar' => true],
                'change' => ['label' => 'Change', 'type' => 'change'],
            ],
            'rows' => $rows,
        ];
    }

    /** @return array{columns: array<string, array<string, mixed>>, rows: list<array<string, mixed>>} */
    protected function goalsTable(DateRange $range): array
    {
        $columns = [
            'name' => ['label' => 'Goal', 'type' => 'text'],
            'events' => ['label' => 'Times', 'type' => 'count', 'bar' => true],
            'visits' => ['label' => 'Converting visits', 'type' => 'count'],
            'rate' => ['label' => 'Conversion rate', 'type' => 'percent'],
        ];

        if ($range->compare) {
            $columns['change'] = ['label' => 'Change', 'type' => 'change'];
        }

        return ['columns' => $columns, 'rows' => array_values(array_map(fn (array $goal) => [
            'name' => $goal['label'],
            'events' => $goal['events'],
            'visits' => $goal['visits'],
            'rate' => $goal['rate'],
            'change' => $goal['previous'] !== null ? Format::change($goal['events'], $goal['previous']['events']) : null,
        ], $this->goals($range)))];
    }

    /**
     * Goals per traffic source: converting visits of each goal and the conversion rate of the source.
     *
     * @return array{columns: array<string, array<string, mixed>>, rows: list<array<string, mixed>>}
     */
    protected function goalsBySourceTable(DateRange $range, int $limit): array
    {
        $sources = $this->reports->top('source_type', $range->from, $range->to, $limit, 'visits');
        $goals = $this->reports->goalBreakdown('source_type', $range->from, $range->to)->groupBy('value');

        $columns = ['name' => ['label' => 'Source', 'type' => 'text'], 'visits' => ['label' => 'Visits', 'type' => 'count']];

        foreach (EventType::goals() as $goal) {
            $columns[$goal->value] = ['label' => $goal->getLabel(), 'type' => 'count'];
        }

        $columns['rate'] = ['label' => 'Conversion rate', 'type' => 'percent', 'help' => 'Visits that reached a goal (any goal, counted once per goal) out of all visits from the source.'];

        return ['columns' => $columns, 'rows' => $sources->map(function (object $source) use ($goals): array {
            $byGoal = ($goals->get((string) $source->value) ?? collect())->keyBy('goal');
            $row = ['name' => $this->displayName('source_type', (string) $source->value, null), 'visits' => (int) $source->visits];
            $converting = 0;

            foreach (EventType::goals() as $goal) {
                $row[$goal->value] = (int) ($byGoal->get($goal->value)->events ?? 0);
                $converting += (int) ($byGoal->get($goal->value)->visits ?? 0);
            }

            return $row + ['rate' => $this->rate(min($converting, (int) $source->visits), (int) $source->visits, 2)];
        })->values()->all()];
    }

    /**
     * Goals per article: how often each goal was reached on the article, per 100 views.
     *
     * @return array{columns: array<string, array<string, mixed>>, rows: list<array<string, mixed>>}
     */
    protected function goalsByArticleTable(DateRange $range, int $limit): array
    {
        $goals = $this->reports->goalBreakdown('article', $range->from, $range->to)->groupBy('value');
        $totals = $goals->map(fn (Collection $rows) => (int) $rows->sum('events'))->sortDesc()->take($limit);
        $articles = $this->reports->forValues('article', $totals->keys()->map(fn ($id) => (string) $id)->all(), $range->from, $range->to);

        $columns = ['name' => ['label' => 'Article', 'type' => 'text'], 'page_views' => ['label' => 'Views', 'type' => 'count']];

        foreach (EventType::goals() as $goal) {
            $columns[$goal->value] = ['label' => $goal->getLabel(), 'type' => 'count'];
        }

        $columns['events'] = ['label' => 'All goals', 'type' => 'count', 'bar' => true];
        $columns['rate'] = ['label' => 'Goals per 100 views', 'type' => 'decimal'];

        return ['columns' => $columns, 'rows' => $totals->map(function (int $events, string|int $id) use ($goals, $articles): array {
            $article = $articles->get((string) $id);
            $byGoal = $goals->get($id)->keyBy('goal');
            $views = (int) ($article->page_views ?? 0);
            $row = ['name' => (string) ($article->label ?? '#'.$id), 'page_views' => $views];

            foreach (EventType::goals() as $goal) {
                $row[$goal->value] = (int) ($byGoal->get($goal->value)->events ?? 0);
            }

            return $row + ['events' => $events, 'rate' => $views > 0 ? round($events / $views * 100, 2) : 0.0, '_value' => (string) $id];
        })->values()->all()];
    }

    /**
     * One article split by source type or by country.
     *
     * @return array{columns: array<string, array<string, mixed>>, rows: list<array<string, mixed>>}
     */
    protected function articleSplitTable(string $dimension, string $nameLabel, DateRange $range, int $limit, string $articleId): array
    {
        $rows = $articleId === '' ? collect() : $this->reports->topWithPrefix($dimension, $articleId.'|', $range->from, $range->to, $limit);
        $total = max(1, (int) $rows->sum('page_views'));

        return [
            'columns' => [
                'name' => ['label' => $nameLabel, 'type' => $dimension === 'article_country' ? 'country' : 'text'],
                'page_views' => ['label' => 'Views', 'type' => 'count', 'bar' => true],
                'share' => ['label' => 'Share', 'type' => 'percent'],
                'visitors' => ['label' => 'Visitors', 'type' => 'count'],
                'avg_engaged' => ['label' => 'Avg. engaged', 'type' => 'duration'],
            ],
            'rows' => $rows->map(function (object $row) use ($dimension, $total): array {
                $value = Str::after((string) $row->value, '|');
                $views = (int) $row->page_views;

                return [
                    'name' => $this->displayName($dimension === 'article_country' ? 'country' : 'source_type', $value, $row->label),
                    'page_views' => $views,
                    'share' => $this->rate($views, $total),
                    'visitors' => (int) $row->visitors,
                    'avg_engaged' => $views > 0 ? (int) round((int) $row->engaged_seconds / $views) : 0,
                    '_code' => $dimension === 'article_country' ? $value : null,
                ];
            })->values()->all(),
        ];
    }

    /**
     * The biggest source (or country) of every article in the range: article id => name.
     *
     * @return array<string, string>
     */
    protected function mainSplit(string $dimension, DateRange $range): array
    {
        $main = [];

        foreach ($this->reports->top($dimension, $range->from, $range->to, 5000) as $row) {
            [$articleId, $value] = array_pad(explode('|', (string) $row->value, 2), 2, '');

            // Rows come biggest first, so the first one of each article is its main one.
            $main[$articleId] ??= $dimension === 'article_country'
                ? trim(Countries::flag($value).' '.($row->label ?: $value))
                : $this->displayName('source_type', $value, null);
        }

        return $main;
    }

    /** Previous-period rows of the values shown, keyed by value. */
    protected function previousOf(string $dimension, Collection $rows, DateRange $range): Collection
    {
        $previous = $range->previous();

        return $this->reports->forValues($dimension, $rows->pluck('value')->map(fn ($value) => (string) $value)->all(), $previous->from, $previous->to);
    }

    protected function displayName(string $dimension, string $value, ?string $label): string
    {
        return match ($dimension) {
            'source_type' => SourceType::tryFrom($value)?->getLabel() ?? Str::headline($value),
            'country' => (string) ($label ?: $value),
            'country_city' => (string) ($label ?: Str::after($value, '|')).', '.Str::before($value, '|'),
            'device_type' => Label::of(Str::headline($value)),
            'screen_size' => Label::of((string) ($label ?: $value)),
            'hour' => sprintf('%02d:00', (int) $value),
            default => (string) ($label ?: $value),
        };
    }

    protected function rate(int|float $part, int|float $whole, int $precision = 1): float
    {
        return $whole > 0 ? round($part / $whole * 100, $precision) : 0.0;
    }
}
