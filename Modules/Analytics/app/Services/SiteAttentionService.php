<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use App\Models\Tenant;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Core\Enums\SiteStatus;
use Modules\Seo\Services\SeoService;
use Modules\Sites\Services\SiteContext;

/**
 * Command center: which sites need attention and why
 * (no fresh articles, traffic drop, weak SEO, not live).
 */
class SiteAttentionService
{
    public const STALE_DAYS = 3;

    public const TRAFFIC_DROP_PERCENT = 30;

    public const MIN_SEO_SCORE = 60;

    public function __construct(
        protected SiteContext $sites,
        protected AnalyticsReportService $reports,
        protected ArticleRepositoryInterface $articles,
        protected SeoService $seo,
    ) {
    }

    /**
     * One entry per site, sites with the most problems first.
     *
     * @return list<array{id: string, name: string, issues: list<array{level: string, text: string}>, last_published: ?string, seo_average: ?int}>
     */
    public function report(): array
    {
        $traffic = $this->reports->sitesComparison('7d');
        $rows = [];

        foreach ($this->sites->switchableSites() as $site) {
            $rows[] = $this->siteReport($site, $traffic[$site->id] ?? null);
        }

        usort($rows, fn (array $a, array $b) => count($b['issues']) <=> count($a['issues']));

        return $rows;
    }

    /**
     * @param  array{current: array<string, mixed>, previous: array<string, mixed>}|null  $traffic
     * @return array{id: string, name: string, issues: list<array{level: string, text: string}>, last_published: ?string, seo_average: ?int}
     */
    protected function siteReport(Tenant $site, ?array $traffic): array
    {
        [$lastPublished, $seo] = $site->run(fn () => [
            $this->articles->latestLive(1)->first()?->published_at,
            $this->seo->healthSummary(),
        ]);

        $issues = [];

        if ($site->status !== SiteStatus::Active) {
            $issues[] = ['level' => 'warning', 'text' => __('analytics.attention.not_public', ['status' => $site->status->getLabel()])];
        }

        if ($lastPublished === null) {
            $issues[] = ['level' => 'danger', 'text' => __('analytics.attention.no_articles')];
        } elseif ($lastPublished->lt(now()->subDays(self::STALE_DAYS))) {
            $issues[] = ['level' => 'warning', 'text' => __('analytics.attention.stale', ['time' => $lastPublished->diffForHumans(syntax: true)])];
        }

        $now = (int) ($traffic['current']['page_views'] ?? 0);
        $before = (int) ($traffic['previous']['page_views'] ?? 0);

        if ($before > 0 && $now < $before * (1 - self::TRAFFIC_DROP_PERCENT / 100)) {
            $issues[] = ['level' => 'danger', 'text' => __('analytics.attention.traffic_down', ['percent' => round((1 - $now / $before) * 100)])];
        }

        if ($seo['average'] !== null && $seo['average'] < self::MIN_SEO_SCORE) {
            $issues[] = ['level' => 'warning', 'text' => __('analytics.attention.seo_average', ['score' => $seo['average']])];
        }

        if ($seo['poor'] > 0) {
            $issues[] = ['level' => 'info', 'text' => trans_choice('analytics.attention.seo_poor', (int) $seo['poor'], ['count' => $seo['poor']])];
        }

        return [
            'id' => (string) $site->id,
            'name' => (string) $site->name,
            'issues' => $issues,
            'last_published' => $lastPublished?->diffForHumans(),
            'seo_average' => $seo['average'],
        ];
    }
}
