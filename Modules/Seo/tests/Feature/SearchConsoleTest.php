<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;
use Modules\Seo\Models\SearchConsoleInspection;
use Modules\Seo\Models\SearchConsolePage;
use Modules\Seo\Services\SearchConsoleReportService;
use Modules\Seo\Services\SearchConsoleService;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 17 step 3: Google Search Console data per site. No real Google calls (Http fakes, a throwaway key). */
beforeEach(function () {
    $this->withoutVite();
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance']);

    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $pem);
    config()->set('seo.search_console.credentials', json_encode([
        'type' => 'service_account',
        'client_email' => 'reader@test-project.iam.gserviceaccount.com',
        'private_key' => $pem,
        'token_uri' => 'https://oauth2.googleapis.com/token',
    ]));
});

function consoleArticle(string $title, string $publishedAt): Article
{
    return app(ArticleService::class)->create([
        'title' => $title,
        'body' => '<p>Body text.</p>',
        'category_id' => Category::where('slug', 'bitcoin')->value('id'),
        'status' => ArticleStatus::Published,
        'published_at' => $publishedAt,
    ]);
}

function fakeSearchConsole(string $articlePath, array &$sent): void
{
    Http::fake(function (Request $request) use ($articlePath, &$sent) {
        $sent[] = $request->url();

        if (str_contains($request->url(), 'oauth2.googleapis.com/token')) {
            return Http::response(['access_token' => 'test-token', 'expires_in' => 3600]);
        }

        if (str_contains($request->url(), 'urlInspection')) {
            return Http::response(['inspectionResult' => ['indexStatusResult' => [
                'verdict' => 'NEUTRAL', 'coverageState' => 'Discovered - currently not indexed',
            ]]]);
        }

        if (str_contains($request->url(), '/searchAnalytics/query')) {
            $day = now()->subDay()->toDateString();

            return Http::response(['rows' => $request['dimensions'] === ['date', 'page']
                ? [
                    ['keys' => [$day, 'https://finance.mediaverse.localhost'.$articlePath], 'clicks' => 4, 'impressions' => 100, 'position' => 9.0],
                    ['keys' => [$day, 'http://finance.mediaverse.localhost'.$articlePath.'/'], 'clicks' => 1, 'impressions' => 100, 'position' => 11.0],
                ]
                : [
                    ['keys' => ['https://finance.mediaverse.localhost'.$articlePath, 'bitcoin etf outflows'], 'clicks' => 2, 'impressions' => 140, 'position' => 12.4],
                ]]);
        }

        if (str_ends_with($request->url(), '/sites')) {
            return Http::response(['siteEntry' => [['siteUrl' => 'sc-domain:finance.mediaverse.localhost']]]);
        }

        return Http::response([], 404);
    });
}

it('uses the domain property of the site unless one is set', function () {
    $this->site->run(function () {
        $console = app(SearchConsoleService::class);
        expect($console->property())->toBe('sc-domain:finance.mediaverse.localhost')
            ->and($console->isConfigured())->toBeTrue();

        app(SiteSettingsService::class)->save(['indexing' => ['search_console_property' => 'https://finance.example.com/']]);
        expect(app(SearchConsoleService::class)->property())->toBe('https://finance.example.com/');

        config()->set('seo.search_console.credentials', null);
        expect(app(SearchConsoleService::class)->isConfigured())->toBeFalse();
    });
});

it('copies page clicks, queries and index status, and reports striking distance and not indexed articles', function () {
    $this->site->run(function () {
        $article = consoleArticle('Bitcoin ETF outflows hit a record', now()->subDays(5)->toDateTimeString());
        $sent = [];
        fakeSearchConsole($article->url(), $sent);

        $result = app(SearchConsoleService::class)->sync();

        expect($result)->toBe(['pages' => 2, 'queries' => 1, 'inspected' => 1]);

        // http/https and the trailing slash are one page: clicks and impressions added, position weighted.
        $page = SearchConsolePage::query()->sole();
        expect($page->path)->toBe($article->url())
            ->and($page->clicks)->toBe(5)
            ->and($page->impressions)->toBe(200)
            ->and((float) $page->position)->toBe(10.0);

        expect(SearchConsoleInspection::query()->sole())
            ->article_id->toBe($article->id)
            ->verdict->toBe('NEUTRAL');

        $report = app(SearchConsoleReportService::class)->report();
        expect($report['totals']['current']['clicks'] ?? null)->toBe(5)
            ->and($report['striking'])->toHaveCount(1)
            ->and($report['striking'][0]['query'])->toBe('bitcoin etf outflows')
            ->and($report['striking'][0]['article']?->id)->toBe($article->id)
            ->and($report['not_indexed'][0]['article']?->id)->toBe($article->id);

        // An article checked this week is not inspected again.
        $sent = [];
        expect(app(SearchConsoleService::class)->sync()['inspected'])->toBe(0)
            ->and(collect($sent)->filter(fn (string $url): bool => str_contains($url, 'urlInspection')))->toBeEmpty();
    });
});

it('lists the properties the service account can read', function () {
    $sent = [];
    fakeSearchConsole('/x', $sent);

    expect(app(SearchConsoleService::class)->properties())->toBe(['sc-domain:finance.mediaverse.localhost']);
});

it('stops with Google\'s message when access is refused', function () {
    $this->site->run(function () {
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'test-token', 'expires_in' => 3600]),
            '*' => Http::response(['error' => ['message' => 'User does not have sufficient permission']], 403),
        ]);

        expect(fn () => app(SearchConsoleService::class)->sync())
            ->toThrow(RuntimeException::class, 'Search Console answered 403: User does not have sufficient permission');
    });
});
