<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Modules\Analytics\Data\PageViewData;
use Modules\Analytics\Models\BotHit;
use Modules\Analytics\Models\PageView;
use Modules\Analytics\Models\Visit;
use Modules\Analytics\Models\Visitor;
use Modules\Analytics\Services\TrackingService;

const IPHONE_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

function pageView(string $path = '/crypto', array $overrides = []): PageViewData
{
    return new PageViewData(...array_merge([
        'uuid' => (string) Str::uuid7(),
        'url' => 'http://finance.mediaverse.localhost'.$path,
        'path' => $path,
        'referrer' => 'https://www.google.com/',
        'userAgent' => IPHONE_UA,
        'ip' => '203.0.113.5',
        'language' => 'en-us',
        'visitorCookie' => 'visitor-1',
        'headers' => [],
        'siteHosts' => ['finance.mediaverse.localhost'],
        'occurredAt' => CarbonImmutable::now(),
    ], $overrides));
}

beforeEach(function () {
    tenancy()->initialize($this->createSite('finance'));
    $this->tracking = app(TrackingService::class);
});

it('creates a visitor, a visit and a page view for a new visitor', function () {
    $pageView = $this->tracking->record(pageView());

    expect($pageView)->toBeInstanceOf(PageView::class)
        ->and(Visitor::count())->toBe(1)
        ->and(Visit::count())->toBe(1)
        ->and(PageView::count())->toBe(1);

    $visit = Visit::first();
    expect($visit->source_type->value ?? $visit->source_type)->toBe('search')
        ->and($visit->device_type)->toBe('smartphone')
        ->and((bool) $visit->is_new_visitor)->toBeTrue()
        ->and((bool) $visit->is_bounce)->toBeTrue()
        ->and($visit->landing_path)->toBe('/crypto');

    expect(Visitor::first()->visits_count)->toBe(1)
        ->and(Visitor::first()->page_views_count)->toBe(1);
});

it('reuses the visit within 30 minutes and starts a new one after', function () {
    $start = CarbonImmutable::now()->startOfDay()->addHours(10);

    $this->tracking->record(pageView('/a', ['occurredAt' => $start]));
    $this->tracking->record(pageView('/b', ['occurredAt' => $start->addMinutes(10)]));

    expect(Visit::count())->toBe(1);
    $visit = Visit::first();
    expect($visit->page_views_count)->toBe(2)
        ->and((bool) $visit->is_bounce)->toBeFalse()
        ->and($visit->exit_path)->toBe('/b');

    $this->tracking->record(pageView('/c', ['occurredAt' => $start->addMinutes(41)]));

    expect(Visit::count())->toBe(2)
        ->and(Visitor::count())->toBe(1)
        ->and((bool) Visit::latest('id')->first()->is_new_visitor)->toBeFalse()
        ->and(Visitor::first()->visits_count)->toBe(2);
});

it('records bots separately', function () {
    $result = $this->tracking->record(pageView('/x', ['userAgent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)']));

    expect($result)->toBeNull()
        ->and(BotHit::count())->toBe(1)
        ->and(BotHit::first()->bot_name)->toBe('Googlebot')
        ->and(Visit::count())->toBe(0)
        ->and(PageView::count())->toBe(0);
});

it('records engagement, capped at 30 minutes, and clears the bounce', function () {
    $pageView = $this->tracking->record(pageView());

    expect($this->tracking->recordEngagement($pageView->uuid, 5, 40))->toBeTrue();
    expect((bool) Visit::first()->is_bounce)->toBeTrue();

    $this->tracking->recordEngagement($pageView->uuid, 99999, 150, 390, 844);

    $pageView->refresh();
    $visit = Visit::first();
    expect($pageView->engaged_seconds)->toBe(1800)
        ->and($pageView->scroll_depth)->toBe(100)
        ->and($visit->engaged_seconds)->toBe(1800)
        ->and((bool) $visit->is_bounce)->toBeFalse()
        ->and($visit->screen_width)->toBe(390);

    expect($this->tracking->recordEngagement((string) Str::uuid(), 10, 10))->toBeFalse();
});

it('keeps each site\'s visits in its own database', function () {
    $this->tracking->record(pageView());
    expect(PageView::count())->toBe(1);

    tenancy()->initialize($this->createSite('gaming'));

    expect(PageView::count())->toBe(0)
        ->and(Visit::count())->toBe(0);
});
