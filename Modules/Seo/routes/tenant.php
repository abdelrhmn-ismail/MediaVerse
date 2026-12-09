<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Seo\Http\Controllers\Front\FeedController;
use Modules\Seo\Http\Controllers\Front\IndexNowKeyController;
use Modules\Seo\Http\Controllers\Front\MissingPageController;
use Modules\Seo\Http\Controllers\Front\RobotsController;
use Modules\Seo\Http\Controllers\Front\SitemapController;
use Modules\Seo\Http\Controllers\Front\TopicController;
use Modules\Sites\Http\Middleware\EnsureSiteIsAvailable;

// Loaded inside the "site" middleware group (routes/tenant.php).

// Served for draft and maintenance sites too, so crawlers are told to stay away.
Route::get('/robots.txt', RobotsController::class)
    ->withoutMiddleware(EnsureSiteIsAvailable::class)
    ->name('seo.robots');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('seo.sitemap');
Route::get('/sitemap-main.xml', [SitemapController::class, 'main'])->name('seo.sitemap.main');
Route::get('/sitemap-articles-{page}.xml', [SitemapController::class, 'articles'])->whereNumber('page')->name('seo.sitemap.articles');
Route::get('/news-sitemap.xml', [SitemapController::class, 'news'])->name('seo.sitemap.news');

Route::get('/feed', [FeedController::class, 'site'])->name('seo.feed');
Route::get('/feed/{path}', [FeedController::class, 'category'])
    ->where('path', '[a-z0-9\-]+(/[a-z0-9\-]+)?')
    ->name('seo.feed.category');

// Topic hub pages.
Route::get('/topic/{slug}', TopicController::class)->where('slug', '[a-z0-9\-]+')->name('seo.topic');

// IndexNow key file.
Route::get('/{key}.txt', IndexNowKeyController::class)->where('key', '[a-f0-9]{32}')->name('seo.indexnow.key');

// Any other path: the theme's 404 page, redirects and the 404 monitor (HandleMissingPages).
// A fallback route, checked after the Articles fallback (/{category}/{slug}): fallbacks are
// matched in the order they are registered, and module route files load alphabetically.
Route::get('/{missing}', MissingPageController::class)
    ->where('missing', '.*')
    ->fallback()
    ->name('seo.missing');
