<?php

declare(strict_types=1);

namespace Modules\Analytics\Console;

use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Analytics\Data\PageViewData;
use Modules\Analytics\Enums\EventType;
use Modules\Analytics\Services\RollupService;
use Modules\Analytics\Services\TrackingService;
use Modules\Articles\Services\PublicContentService;

/**
 * Fills a site with realistic fake traffic so the dashboards can be tried locally.
 * Goes through the real TrackingService (classification, devices, sessions); refuses to run in production.
 */
class DemoTrafficCommand extends Command
{
    protected $signature = 'analytics:demo {site : Site id, e.g. finance} {--days=30} {--visits=60 : Average visits per day}';

    protected $description = 'Generate fake visits for a site (local development only)';

    protected const USER_AGENTS = [
        'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1',
        'Mozilla/5.0 (Linux; Android 14; SM-S918B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Safari/605.1.15',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:133.0) Gecko/20100101 Firefox/133.0',
        'Mozilla/5.0 (iPad; CPU OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1',
        'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
    ];

    protected const REFERRERS = [
        ['https://www.google.com/', 30], [null, 20], ['https://www.bing.com/', 5], ['https://duckduckgo.com/', 3],
        ['https://t.co/x1', 8], ['https://www.facebook.com/', 8], ['https://www.reddit.com/r/investing/', 6],
        ['https://www.linkedin.com/', 4], ['https://news.ycombinator.com/', 3], ['https://mail.google.com/', 3],
        ['utm:newsletter:email:weekly-digest', 5], ['utm:x:social:launch-week', 5],
        ['https://chatgpt.com/', 3], ['https://www.perplexity.ai/', 2], ['https://news.google.com/', 4],
        ['android-app://com.google.android.googlequicksearchbox/', 3],
    ];

    protected const SEARCH_TERMS = [['bitcoin', 12], ['inflation', 4], ['gpu prices', 3], ['election results', 2], ['xyzzy', 0]];

    protected const OUTBOUND_LINKS = ['https://www.sec.gov/', 'https://store.steampowered.com/', 'https://www.reuters.com/'];

    protected const SHARE_NETWORKS = ['X', 'Facebook', 'WhatsApp', 'LinkedIn', 'Copy link'];

    /** Public IPs in different countries (for the GeoIP lookup). */
    protected const IPS = ['8.8.8.8', '41.33.0.1', '81.2.69.142', '5.62.60.1', '1.1.1.1', '62.210.16.1', '203.0.113.1', '91.198.174.192', '177.67.80.1', '106.51.0.1', '196.25.1.1', '154.0.0.1'];

    public function handle(TrackingService $tracking, RollupService $rollup): int
    {
        if (app()->isProduction()) {
            $this->error('Not available in production.');

            return self::FAILURE;
        }

        $site = Tenant::find($this->argument('site'));

        if ($site === null) {
            $this->error('Unknown site.');

            return self::FAILURE;
        }

        $days = max(1, (int) $this->option('days'));
        $perDay = max(1, (int) $this->option('visits'));
        $host = $site->primaryDomain() ?? $site->id.'.mediaverse.localhost';

        $site->run(function () use ($tracking, $rollup, $days, $perDay, $host): void {
            $paths = $this->paths();
            $visitors = collect(range(1, $perDay * 3))->map(fn () => (string) Str::uuid())->all();
            $bar = $this->output->createProgressBar($days);

            for ($d = $days - 1; $d >= 0; $d--) {
                $day = CarbonImmutable::today()->subDays($d);
                $count = (int) round($perDay * (0.6 + mt_rand(0, 80) / 100) * ($day->isWeekend() ? 0.7 : 1));

                for ($i = 0; $i < $count; $i++) {
                    $start = $day->addSeconds(mt_rand(0, $d === 0 ? max(1, (int) now()->secondsSinceMidnight()) : 86399));
                    $this->fakeVisit($tracking, $host, $paths, $visitors, $start);
                }

                $rollup->rollupDay($day);
                $bar->advance();
            }

            $bar->finish();
        });

        $rollup->rollupSites([CarbonImmutable::today()], $site->id);
        $this->newLine();
        $this->info("Demo traffic generated for {$site->name}.");

        return self::SUCCESS;
    }

    /**
     * @param  list<array{0: string, 1: string, 2: string, 3: ?Model}>  $paths
     * @param  list<string>  $visitors
     */
    protected function fakeVisit(TrackingService $tracking, string $host, array $paths, array $visitors, CarbonImmutable $start): void
    {
        $ua = self::USER_AGENTS[array_rand(self::USER_AGENTS)];
        $ip = self::IPS[array_rand(self::IPS)];
        $cookie = mt_rand(1, 100) <= 85 ? $visitors[array_rand($visitors)] : null;
        $referrer = $this->weighted(self::REFERRERS);
        $query = '';

        if (is_string($referrer) && str_starts_with($referrer, 'utm:')) {
            [, $source, $medium, $campaign] = explode(':', $referrer);
            $query = "?utm_source={$source}&utm_medium={$medium}&utm_campaign={$campaign}";
            $referrer = null;
        }

        $pages = mt_rand(1, 100) <= 55 ? 1 : mt_rand(2, 6);
        $time = $start;

        for ($p = 0; $p < $pages; $p++) {
            [$path, $title, $pageType, $viewable] = $paths[array_rand($paths)];
            $search = $p > 0 && mt_rand(1, 100) <= 4 ? self::SEARCH_TERMS[array_rand(self::SEARCH_TERMS)] : null;

            if ($search !== null) {
                [$path, $title, $pageType, $viewable] = ['/search', 'Search: '.$search[0], 'search', null];
            }

            $data = new PageViewData(
                uuid: (string) Str::uuid7(),
                url: "http://{$host}{$path}".($p === 0 ? $query : ''),
                path: $path,
                referrer: $p === 0 ? $referrer : "http://{$host}/",
                userAgent: $ua,
                ip: $ip,
                language: ['en-us', 'en-gb', 'en', 'ar', 'de', 'fr'][mt_rand(0, 5)],
                visitorCookie: $cookie,
                headers: [],
                siteHosts: [$host],
                occurredAt: $time,
                pageType: $pageType,
                viewableType: $viewable?->getMorphClass(),
                viewableId: $viewable?->getKey(),
                title: $title,
                searchTerm: $search[0] ?? null,
                searchResults: $search[1] ?? null,
            );

            $view = $tracking->record($data);

            if ($view === null) {
                return; // bot
            }

            $tracking->recordEngagement($view->uuid, $pages === 1 ? mt_rand(2, 30) : mt_rand(5, 240), mt_rand(10, 100), [390, 1440, 1920, 820][mt_rand(0, 3)], [844, 900, 1080, 1180][mt_rand(0, 3)]);

            // A few goals: share and outbound clicks.
            if (mt_rand(1, 100) <= 3) {
                $tracking->recordClientGoal($view->uuid, EventType::ShareClick, self::SHARE_NETWORKS[array_rand(self::SHARE_NETWORKS)], $time->addSeconds(30));
            } elseif (mt_rand(1, 100) <= 4) {
                $tracking->recordClientGoal($view->uuid, EventType::OutboundClick, self::OUTBOUND_LINKS[array_rand(self::OUTBOUND_LINKS)], $time->addSeconds(40));
            }

            $time = $time->addSeconds(mt_rand(20, 300));
        }
    }

    /**
     * Pages to visit: the site's real categories and articles (articles twice, they are read more).
     * A site without content gets a few made-up paths so the dashboards still fill.
     *
     * @return list<array{0: string, 1: string, 2: string, 3: ?Model}> [path, title, page type, viewable]
     */
    protected function paths(): array
    {
        $content = app(PublicContentService::class);
        $paths = [['/', 'Home', 'home', null]];

        foreach ($content->menu() as $category) {
            $paths[] = [$category->url(), $category->name, 'category', $category];

            foreach ($content->categoryArticles($category)->items() as $article) {
                $paths[] = [$article->url(), $article->title, 'article', $article];
                $paths[] = [$article->url(), $article->title, 'article', $article];
            }
        }

        if (count($paths) > 1) {
            return $paths;
        }

        foreach (['Markets' => 'Stocks rally on rate-cut hopes', 'World' => 'Leaders meet for talks', 'Reviews' => 'A stunning sequel'] as $category => $title) {
            $paths[] = ['/'.Str::slug($category), $category, 'category', null];
            $paths[] = ['/'.Str::slug($category).'/'.Str::slug($title), $title, 'article', null];
        }

        return $paths;
    }

    /** @param  list<array{0: mixed, 1: int}>  $options */
    protected function weighted(array $options): mixed
    {
        $roll = mt_rand(1, array_sum(array_column($options, 1)));

        foreach ($options as [$value, $weight]) {
            if (($roll -= $weight) <= 0) {
                return $value;
            }
        }

        return $options[0][0];
    }
}
