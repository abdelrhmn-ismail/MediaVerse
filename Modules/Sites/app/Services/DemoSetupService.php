<?php

declare(strict_types=1);

namespace Modules\Sites\Services;

use App\Models\Tenant;
use App\Models\User;
use Modules\Admins\Services\AdminUserService;
use Modules\Articles\Services\DemoContentService;
use Modules\Core\Enums\SiteNiche;
use Modules\Core\Enums\SiteStatus;
use Modules\Markets\Services\MarketService;
use Modules\Newsletter\Services\NewsletterService;
use Modules\Pages\Services\DemoPagesService;
use Modules\Sites\Repositories\Contracts\SiteRepositoryInterface;

/**
 * Sets up the local demo: the three sites (finance, gaming, news), each with its own
 * database, default categories, demo content, pages and menus, and newsletter sign-ups, plus a Super
 * Admin for the panel. The finance site also gets market prices (default instruments, demo provider).
 * Everything goes through the normal services. Existing sites are kept as they are
 * unless $fresh is set, which deletes and recreates them (and their databases).
 */
class DemoSetupService
{
    /** @var list<array{id: string, name: string, theme: string, niche: SiteNiche, tagline: string, markets: bool}> */
    public const SITES = [
        ['id' => 'finance', 'name' => 'MediaVerse Finance', 'theme' => 'finance', 'niche' => SiteNiche::Business, 'tagline' => 'Markets, money and the economy', 'markets' => true],
        ['id' => 'gaming', 'name' => 'MediaVerse Gaming', 'theme' => 'gaming', 'niche' => SiteNiche::Gaming, 'tagline' => 'Reviews, guides and esports', 'markets' => false],
        ['id' => 'news', 'name' => 'MediaVerse News', 'theme' => 'news', 'niche' => SiteNiche::GeneralNews, 'tagline' => 'The stories that matter, every day', 'markets' => false],
    ];

    public function __construct(
        protected SiteService $sites,
        protected SiteRepositoryInterface $siteRepository,
        protected SiteSettingsService $settings,
        protected AdminUserService $admins,
        protected DemoContentService $content,
        protected NewsletterService $newsletter,
        protected DemoPagesService $pages,
        protected MarketService $markets,
    ) {
    }

    /**
     * Creates (or with $fresh, recreates) the demo sites.
     *
     * @param  string  $baseDomain  e.g. "mediaverse.localhost": sites get "{id}.{baseDomain}"
     * @return list<array{site: Tenant, created: bool, articles: int}>
     */
    public function createSites(string $baseDomain, int $articlesPerSite, bool $fresh = false): array
    {
        $report = [];

        foreach (self::SITES as $demo) {
            /** @var Tenant|null $existing */
            $existing = $this->siteRepository->find($demo['id']);

            if ($existing !== null && ! $fresh) {
                $report[] = ['site' => $existing, 'created' => false, 'articles' => 0];

                continue;
            }

            if ($existing !== null) {
                $this->sites->delete($existing);
            }

            $site = $this->sites->create([
                'id' => $demo['id'],
                'name' => $demo['name'],
                'theme' => $demo['theme'],
                'niche' => $demo['niche'],
                'status' => SiteStatus::Active,
                'domains' => ["{$demo['id']}.{$baseDomain}"],
            ]);

            $articles = (int) $site->run(function () use ($demo, $articlesPerSite): int {
                $this->settings->save(['branding' => ['tagline' => $demo['tagline']]]);

                foreach (range(1, 12) as $n) {
                    $this->newsletter->subscribe("reader{$n}@example.com", $n % 3 === 0 ? '/newsletter' : '/');
                }

                $articles = $this->content->generate($demo['niche']->value, $articlesPerSite);
                $this->pages->generate($demo['name']);

                if ($demo['markets']) {
                    $this->settings->save(['markets' => ['enabled' => true, 'ticker' => true, 'page' => true]]);
                    $this->markets->installDefaults();
                    $this->markets->refresh();
                }

                return $articles;
            });

            $report[] = ['site' => $site, 'created' => true, 'articles' => $articles];
        }

        return $report;
    }

    /** The Super Admin for the demo; an existing user with that email is kept (returns null). */
    public function createAdmin(string $email, string $password): ?User
    {
        if ($this->admins->findByEmail($email) !== null) {
            return null;
        }

        return $this->admins->createSuperAdmin('Demo Admin', $email, $password);
    }
}
