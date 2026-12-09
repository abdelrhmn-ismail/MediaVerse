<?php

declare(strict_types=1);

use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Services\DiscoveryService;
use Modules\Newsroom\Services\InterestService;
use Modules\Newsroom\Services\NewsroomService;
use Modules\Newsroom\Support\Headline;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 17 step 1: trend radar signals (growth, interest, rising, countries). No outside calls. */

it('counts the outlets that covered a story in the last two hours', function () {
    $signals = [
        ['site' => 'reuters.com', 'time' => now()->subMinutes(20)->toIso8601String()],
        ['site' => 'Reuters.com', 'time' => now()->subMinutes(10)->toIso8601String()],
        ['site' => 'cnbc.com', 'time' => now()->subHour()->toIso8601String()],
        ['site' => 'wsj.com', 'time' => now()->subHours(5)->toIso8601String()],
        ['site' => 'ft.com', 'time' => null],
    ];

    expect(DiscoveryService::growthOf($signals))->toBe(2)
        ->and(DiscoveryService::isRising(3, null))->toBeTrue()
        ->and(DiscoveryService::isRising(3, 5))->toBeFalse()
        ->and(DiscoveryService::isRising(2, 9))->toBeFalse();
});

it('scores a growing, looked-up story above a quiet one', function () {
    $discovery = app(DiscoveryService::class);
    $base = ['sites' => ['a' => true, 'b' => true], 'volume' => 0, 'newest' => time() - 3600];

    expect($discovery->score($base + ['growth' => 3, 'interest' => 50000], 8))
        ->toBeGreaterThan($discovery->score($base + ['growth' => 0, 'interest' => 0], 8))
        ->and($discovery->score(['sites' => array_fill_keys(range(1, 9), true), 'volume' => 1000000, 'newest' => time(), 'growth' => 9, 'interest' => 9000000], 10))->toBe(100);
});

it('reads Wikipedia\'s most-read pages and matches them with stories', function () {
    $pages = app(InterestService::class)->parseWikipedia([
        ['article' => 'Main_Page', 'views' => 5000000],
        ['article' => 'Special:Search', 'views' => 900000],
        ['article' => 'Jensen_Huang', 'views' => 35000],
        ['article' => 'Deaths_in_2026', 'views' => 80000],
        ['article' => 'Warren_Buffett', 'views' => 49000],
    ]);

    expect($pages)->toBe(['Jensen Huang' => 35000, 'Warren Buffett' => 49000]);

    $terms = [
        ['term' => 'Jensen Huang', 'words' => Headline::words('Jensen Huang'), 'views' => 35000, 'kind' => 'wikipedia'],
        ['term' => 'Warren Buffett', 'words' => Headline::words('Warren Buffett'), 'views' => 49000, 'kind' => 'wikipedia'],
    ];

    expect(InterestService::interestOf(Headline::words('Lawmakers to press Jensen Huang on chip exports'), $terms))->toBe(35000)
        ->and(InterestService::interestOf(Headline::words('Huang family buys a house'), $terms))->toBe(0);
});

it('reads Google Trends for the main country and up to four more', function () {
    $this->createSite('finance', ['niche' => SiteNiche::Business])->run(function () {
        app(SiteSettingsService::class)->save(['newsroom' => ['region' => 'us', 'more_regions' => 'gb, CA,xx1, US, au, nz, ie']]);

        expect(app(NewsroomService::class)->regions())->toBe(['US', 'GB', 'CA', 'AU', 'NZ']);
    });
});
