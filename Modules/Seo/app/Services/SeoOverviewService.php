<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use App\Models\Tenant;
use Modules\Seo\Filament\Pages\IndexingSettings;
use Modules\Seo\Filament\Pages\SeoHealth;
use Modules\Seo\Filament\Resources\NotFoundLogs\NotFoundLogResource;
use Modules\Seo\Filament\Resources\Redirects\RedirectResource;
use Modules\Sites\Services\SiteContext;
use Modules\Sites\Services\SiteSettingsService;
use Throwable;

/**
 * Platform admin "SEO overview": the SEO state of every site, read from each site's database,
 * with links into that site's SEO tools (admin/site/{site}/...).
 */
class SeoOverviewService
{
    public const NOT_FOUND_DAYS = 7;

    public function __construct(
        protected SiteContext $sites,
        protected SeoService $seo,
        protected NotFoundService $notFound,
        protected RedirectService $redirects,
        protected IndexNowService $indexNow,
        protected SiteSettingsService $settings,
    ) {
    }

    /**
     * @return list<array{id: string, name: string, status: mixed, average: ?int, articles: int, missing_meta: int, missing_alt: int, not_found: int, redirects: int, indexable: bool, indexnow: bool, last_ping: ?array{at: \Carbon\CarbonInterface, ok: bool, status: ?int}, urls: array<string, string>, error: ?string}>
     */
    public function sites(): array
    {
        $rows = [];

        foreach ($this->sites->switchableSites() as $site) {
            /** @var Tenant $site */
            $row = [
                'id' => (string) $site->id,
                'name' => (string) $site->name,
                'status' => $site->status,
                'average' => null,
                'articles' => 0,
                'missing_meta' => 0,
                'missing_alt' => 0,
                'not_found' => 0,
                'redirects' => 0,
                'indexable' => false,
                'indexnow' => false,
                'last_ping' => null,
                'urls' => [
                    'health' => SeoHealth::getUrl(panel: 'site', tenant: $site),
                    'not_found' => NotFoundLogResource::getUrl('index', panel: 'site', tenant: $site),
                    'redirects' => RedirectResource::getUrl('index', panel: 'site', tenant: $site),
                    'indexing' => IndexingSettings::getUrl(panel: 'site', tenant: $site),
                ],
                'error' => null,
            ];

            try {
                $row = array_merge($row, $site->run(fn (): array => $this->siteNumbers($site)));
            } catch (Throwable $e) {
                // A broken site database should not hide the other sites.
                $row['error'] = $e->getMessage();
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    protected function siteNumbers(Tenant $site): array
    {
        $health = $this->seo->healthSummary();
        $last = $this->indexNow->lastSubmission();

        return [
            'average' => $health['average'],
            'articles' => $health['articles'],
            'missing_meta' => $health['missing_description'],
            'missing_alt' => $health['missing_alt'],
            'not_found' => $this->notFound->countHitInLastDays(self::NOT_FOUND_DAYS),
            'redirects' => $this->redirects->count(),
            'indexable' => $site->isActive() && (bool) $this->settings->get('seo.index', true),
            'indexnow' => $this->indexNow->isEnabled(),
            'last_ping' => $last?->created_at ? ['at' => $last->created_at, 'ok' => $last->isSuccessful(), 'status' => $last->status_code] : null,
        ];
    }
}
