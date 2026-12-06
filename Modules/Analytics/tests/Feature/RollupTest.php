<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Modules\Analytics\Data\PageViewData;
use Modules\Analytics\Models\DailyStat;
use Modules\Analytics\Models\SiteDailyStat;
use Modules\Analytics\Services\RollupService;
use Modules\Analytics\Services\TrackingService;

function rollupPageView(string $path, string $visitor, ?string $referrer, CarbonImmutable $at): PageViewData
{
    return new PageViewData(
        uuid: (string) Str::uuid7(),
        url: 'http://finance.mediaverse.localhost'.$path,
        path: $path,
        referrer: $referrer,
        userAgent: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36',
        ip: null,
        language: 'en',
        visitorCookie: $visitor,
        headers: [],
        siteHosts: ['finance.mediaverse.localhost'],
        occurredAt: $at,
    );
}

it('rolls up a day into daily stats and the central site totals', function () {
    $site = $this->createSite('finance');
    tenancy()->initialize($site);

    $tracking = app(TrackingService::class);
    $day = CarbonImmutable::today()->addHours(9);

    // Visitor A: 2 pages from Google. Visitor B: 1 page, direct.
    $tracking->record(rollupPageView('/crypto', 'a', 'https://www.google.com/', $day));
    $tracking->record(rollupPageView('/stocks', 'a', 'http://finance.mediaverse.localhost/crypto', $day->addMinutes(2)));
    $tracking->record(rollupPageView('/crypto', 'b', null, $day->addMinutes(5)));

    app(RollupService::class)->rollupDay($day);

    $total = DailyStat::where('dimension', 'total')->first();
    expect($total->page_views)->toBe(3)
        ->and($total->visits)->toBe(2)
        ->and($total->visitors)->toBe(2)
        ->and($total->new_visitors)->toBe(2)
        ->and($total->bounces)->toBe(1);

    $sources = DailyStat::where('dimension', 'source_type')->pluck('visits', 'value');
    expect((int) $sources['search'])->toBe(1)
        ->and((int) $sources['direct'])->toBe(1);

    $pages = DailyStat::where('dimension', 'page')->pluck('page_views', 'value');
    expect((int) $pages['/crypto'])->toBe(2)
        ->and((int) $pages['/stocks'])->toBe(1);

    expect((int) DailyStat::where('dimension', 'device_type')->where('value', 'desktop')->value('visits'))->toBe(2);

    // Running it again replaces the day instead of doubling it.
    app(RollupService::class)->rollupDay($day);
    expect(DailyStat::where('dimension', 'total')->count())->toBe(1);

    tenancy()->end();

    $central = SiteDailyStat::where('tenant_id', 'finance')->get();
    expect($central)->toHaveCount(1)
        ->and($central->first()->page_views)->toBe(3)
        ->and($central->first()->visits)->toBe(2);
});

it('rolls up every site from the central context', function () {
    foreach (['finance', 'gaming'] as $id) {
        tenancy()->initialize($this->createSite($id));
        app(TrackingService::class)->record(rollupPageView('/', $id, null, CarbonImmutable::now()));
        tenancy()->end();
    }

    $count = app(RollupService::class)->rollupSites([CarbonImmutable::today()]);

    expect($count)->toBe(2)
        ->and(SiteDailyStat::count())->toBe(2)
        ->and((int) SiteDailyStat::sum('page_views'))->toBe(2); // MySQL returns SUM() as a string
});
