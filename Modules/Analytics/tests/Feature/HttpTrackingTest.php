<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Analytics\Events\PageViewRecorded;
use Modules\Analytics\Models\PageView;
use Modules\Analytics\Models\Visit;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;

beforeEach(function () {
    config(['analytics.dispatch' => 'sync']);

    $this->site = $this->createSite('finance');

    Route::middleware('site')->group(function () {
        Route::get('/_test/html', fn () => response('<html><body>Hello</body></html>'));
        Route::get('/_test/json', fn () => response()->json(['ok' => true]));
    });
});

function siteUrl(string $path): string
{
    return 'http://finance.mediaverse.localhost'.$path;
}

function siteRecords(callable $callback): mixed
{
    tenancy()->initialize(\App\Models\Tenant::find('finance'));
    $result = $callback();
    tenancy()->end();

    return $result;
}

it('records html pages and sets the visitor cookie', function () {
    $response = $this->get(siteUrl('/_test/html'), ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36']);

    $response->assertOk()->assertCookie(config('analytics.visitor_cookie'));

    expect(siteRecords(fn () => PageView::count()))->toBe(1)
        ->and(siteRecords(fn () => PageView::first()->path))->toBe('/_test/html');
});

it('does not record visitors who send Do Not Track', function () {
    $this->get(siteUrl('/_test/html'), ['DNT' => '1', 'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0.0.0'])
        ->assertOk()
        ->assertCookieMissing(config('analytics.visitor_cookie'));

    expect(siteRecords(fn () => PageView::count()))->toBe(0);
});

it('does not record json responses', function () {
    $this->get(siteUrl('/_test/json'))->assertOk();

    expect(siteRecords(fn () => PageView::count()))->toBe(0);
});

it('accepts the engagement beacon without a csrf token', function () {
    $this->get(siteUrl('/_test/html'), ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36']);
    $uuid = siteRecords(fn () => PageView::first()->uuid);

    $this->post(siteUrl('/_mv/beacon'), ['id' => $uuid, 't' => 25, 's' => 60, 'w' => 1440, 'h' => 900])
        ->assertNoContent();

    expect(siteRecords(fn () => PageView::first()->engaged_seconds))->toBe(25)
        ->and(siteRecords(fn () => (bool) Visit::first()->is_bounce))->toBeFalse();
});

it('increments the article view counter for article page views', function () {
    tenancy()->initialize($this->site);

    $category = Category::query()->forceCreate(['name' => 'Analytics test', 'slug' => 'analytics-test']);

    $article = Article::query()->forceCreate([
        'category_id' => $category->id,
        'title' => 'Bitcoin hits a new high',
        'slug' => 'bitcoin-hits-a-new-high',
        'status' => 'published',
        'published_at' => now(),
    ]);

    PageViewRecorded::dispatch('article', $article->getMorphClass(), $article->id);
    PageViewRecorded::dispatch('category', 'category', 1);

    expect($article->fresh()->views_count)->toBe(1);
});
