<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Modules\Admins\Enums\AdminRole;
use Modules\Admins\Repositories\Contracts\AdminUserRepositoryInterface;
use Modules\Analytics\Data\DateRange;
use Modules\Analytics\Mail\WeeklySummaryMail;
use Modules\Analytics\Support\Format;
use Modules\Sites\Services\SiteContext;
use Modules\Sites\Services\SiteSettingsService;

/**
 * The weekly email summary of each site (the last 7 full days against the 7 before),
 * sent to the site's editors: every Super Admin and Editor, or the addresses in the site
 * setting "analytics.weekly_report_emails" (comma separated) when it is filled.
 * A site with the setting "analytics.weekly_report" set to false gets no email.
 */
class WeeklyReportService
{
    public function __construct(
        protected SiteReportService $reports,
        protected RollupService $rollup,
        protected AdminUserRepositoryInterface $admins,
        protected SiteSettingsService $settings,
    ) {
    }

    /**
     * Send the summary of every active site (or one site). Returns the number of emails sent.
     */
    public function sendAll(?string $siteId = null): int
    {
        $sent = 0;

        tenancy()->runForMultiple($siteId !== null ? [$siteId] : null, function (Tenant $site) use (&$sent): void {
            if (! $site->isActive() || $this->settings->get('analytics.weekly_report', true) === false) {
                return;
            }

            $sent += $this->sendForCurrentSite($site);
        });

        return $sent;
    }

    /** Send the current site's summary to its recipients (tenancy initialized). */
    public function sendForCurrentSite(Tenant $site): int
    {
        $recipients = $this->recipients();

        if ($recipients === []) {
            return 0;
        }

        $summary = $this->summary($site);

        // One email per person, so nobody sees the other addresses.
        foreach ($recipients as $email) {
            Mail::to($email)->send(new WeeklySummaryMail($summary));
        }

        return count($recipients);
    }

    /**
     * The numbers of the email: KPIs with change, top articles, sources, countries, goals,
     * searches that found nothing.
     *
     * @return array<string, mixed>
     */
    public function summary(Tenant $site): array
    {
        $range = new DateRange(CarbonImmutable::today()->subDays(7), CarbonImmutable::yesterday(), compare: true, preset: 'custom');

        // Yesterday may not be rolled up completely yet (the hourly roll-up runs at :00).
        $this->rollup->rollupDay($range->to);

        $overview = $this->reports->overview($range);
        $now = $overview['current'];
        $before = $overview['previous'] ?? [];

        $kpi = fn (string $label, string $metric, string $type, bool $lowerIsBetter = false) => [
            'label' => $label,
            'value' => Format::cell($now[$metric], $type),
            'change' => isset($before[$metric]) ? Format::change($now[$metric], $before[$metric]) : null,
            'lowerIsBetter' => $lowerIsBetter,
        ];

        $list = fn (string $report, string $metric, int $limit = 5) => array_map(fn (array $row) => [
            'name' => str_replace('|', '/', (string) $row['name']), // the email shows Markdown tables
            'value' => Format::count((int) $row[$metric]),
            'change' => $row['change'] ?? null,
        ], $this->reports->table($report, $range, $limit)['rows']);

        return [
            'site' => (string) $site->name,
            'siteUrl' => (string) $site->url(),
            'dashboardUrl' => SiteContext::dashboardUrl($site),
            'period' => $range->label(),
            'kpis' => [
                $kpi('Visitors', 'visitors', 'count'),
                $kpi('Sessions', 'visits', 'count'),
                $kpi('Page views', 'page_views', 'count'),
                $kpi('Avg. engaged time', 'avg_engaged_seconds', 'duration'),
                $kpi('Pages per session', 'pages_per_visit', 'decimal'),
                $kpi('Bounce rate', 'bounce_rate', 'percent', lowerIsBetter: true),
            ],
            'articles' => $list('articles', 'page_views'),
            'sources' => $list('source_types', 'visits'),
            'countries' => $list('countries', 'visits'),
            'goals' => array_values(array_map(fn (array $goal) => [
                'name' => $goal['label'],
                'value' => Format::count($goal['events']),
                'change' => $goal['previous'] !== null ? Format::change($goal['events'], $goal['previous']['events']) : null,
            ], $this->reports->goals($range))),
            'noResults' => array_map(fn (array $row) => str_replace('|', '/', (string) $row['term']), $this->reports->table('searches_no_results', $range, 5)['rows']),
        ];
    }

    /** @return list<string> */
    protected function recipients(): array
    {
        $listed = collect(explode(',', (string) $this->settings->get('analytics.weekly_report_emails', '')))
            ->map(fn (string $email) => Str::lower(trim($email)))
            ->filter(fn (string $email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false);

        if ($listed->isNotEmpty()) {
            return $listed->unique()->values()->all();
        }

        return $this->admins->withRoles([AdminRole::SuperAdmin, AdminRole::Editor])
            ->pluck('email')
            ->map(fn ($email) => Str::lower((string) $email))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
