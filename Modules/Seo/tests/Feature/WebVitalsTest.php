<?php

declare(strict_types=1);

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Modules\Core\Enums\SiteNiche;
use Modules\Integrations\Services\IntegrationService;
use Modules\Seo\Filament\Pages\WebVitals;
use Modules\Seo\Services\WebVitalsService;

/** Phase 17 step 7: Core Web Vitals in the site dashboard (CrUX + PageSpeed). No real Google calls. */
beforeEach(function () {
    $this->admin = User::factory()->superAdmin()->create();
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business]);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function fakeGoogleVitals(array &$sent): void
{
    Http::fake(function (Request $request) use (&$sent) {
        $sent[] = $request->url();

        if (str_contains($request->url(), 'chromeuxreport.googleapis.com')) {
            // The whole site has data, single pages do not (too few visits).
            return isset($request['origin'])
                ? Http::response(['record' => [
                    'metrics' => [
                        'largest_contentful_paint' => ['histogram' => [['start' => 0, 'end' => 2500, 'density' => 0.82]], 'percentiles' => ['p75' => 2300]],
                        'interaction_to_next_paint' => ['percentiles' => ['p75' => 260]],
                        'cumulative_layout_shift' => ['percentiles' => ['p75' => '0.31']],
                    ],
                    'collectionPeriod' => ['firstDate' => ['year' => 2026, 'month' => 11, 'day' => 10], 'lastDate' => ['year' => 2026, 'month' => 12, 'day' => 7]],
                ]])
                : Http::response(['error' => ['code' => 404, 'message' => 'chrome ux report data not found']], 404);
        }

        if (str_contains($request->url(), 'pagespeedonline/v5/runPagespeed')) {
            return Http::response([
                'lighthouseResult' => [
                    'categories' => ['performance' => ['score' => 0.87]],
                    'audits' => [
                        'largest-contentful-paint' => ['numericValue' => 2900.5],
                        'cumulative-layout-shift' => ['numericValue' => 0.02],
                        'total-blocking-time' => ['numericValue' => 120],
                    ],
                ],
                'loadingExperience' => ['metrics' => ['CUMULATIVE_LAYOUT_SHIFT_SCORE' => ['percentile' => 5]]],
            ]);
        }

        return Http::response([], 500);
    });
}

it('rates each metric with Google\'s limits', function () {
    expect(WebVitalsService::rating('largest_contentful_paint', 2500))->toBe('good')
        ->and(WebVitalsService::rating('largest_contentful_paint', 3000))->toBe('needs_improvement')
        ->and(WebVitalsService::rating('interaction_to_next_paint', 501))->toBe('poor')
        ->and(WebVitalsService::rating('cumulative_layout_shift', 0.1))->toBe('good')
        ->and(WebVitalsService::rating('cumulative_layout_shift', 0.26))->toBe('poor');
});

it('shows a clear empty state without a key or a public domain, and asks Google nothing', function () {
    $sent = [];
    fakeGoogleVitals($sent);
    $this->openSiteDashboard($this->site);
    $this->actingAs($this->admin);

    Livewire::test(WebVitals::class)->assertOk()->assertSee(__('seo.web_vitals.no_key'));

    config(['seo.pagespeed.api_key' => 'test-key']);
    expect(app(WebVitalsService::class)->origin())->toBeNull(); // finance.mediaverse.localhost

    Livewire::test(WebVitals::class)->assertOk()->assertSee(__('seo.web_vitals.no_domain'))->assertActionHidden('pagespeed');

    expect($sent)->toBe([]);
});

it('reads CrUX for the site and its pages and runs PageSpeed tests', function () {
    $sent = [];
    fakeGoogleVitals($sent);
    config(['seo.pagespeed.api_key' => 'test-key']);
    $this->site->domains()->first()->update(['domain' => 'financedaily.com']);
    $this->site->refresh();
    $this->openSiteDashboard($this->site);
    $this->actingAs($this->admin);

    $vitals = app(WebVitalsService::class);
    $report = $vitals->report();

    expect($report['origin'])->toBe('https://financedaily.com')
        ->and($report['site']['largest_contentful_paint'])->toBe(['p75' => 2300.0, 'good' => 0.82, 'rating' => 'good'])
        ->and($report['site']['interaction_to_next_paint']['rating'])->toBe('needs_improvement')
        ->and($report['site']['cumulative_layout_shift']['rating'])->toBe('poor')
        ->and($report['period'])->toBe('2026-11-10 – 2026-12-07')
        ->and($report['pages'][0]['url'])->toBe('https://financedaily.com/')
        ->and($report['pages'][0]['metrics'])->toBeNull();

    // Kept for 12 hours: a second look asks Google nothing.
    $count = count($sent);
    $vitals->report();
    expect(count($sent))->toBe($count);

    Livewire::test(WebVitals::class)->assertOk()->assertSee('2.30 s')->assertSee(__('seo.web_vitals.no_data_page'))
        ->callAction('pagespeed', ['url' => 'https://financedaily.com/', 'other' => ''])
        ->assertHasNoActionErrors();

    $test = $vitals->tests()[0];
    expect($test['score'])->toBe(87)
        ->and($test['lab']['largest_contentful_paint'])->toBe(2900.5)
        ->and($test['field']['cumulative_layout_shift']['p75'])->toBe(0.05)
        ->and(collect($sent)->contains(fn (string $url): bool => str_contains($url, 'strategy=mobile') && str_contains($url, 'key=test-key')))->toBeTrue();

    // Only pages of the site can be tested.
    expect(fn () => $vitals->test('https://other-site.com/'))->toThrow(RuntimeException::class);
});

it('tests the Google key in Integrations', function () {
    Http::fake(['chromeuxreport.googleapis.com/*' => Http::sequence()
        ->push(['record' => ['metrics' => []]])
        ->push(['error' => ['message' => 'API key not valid']], 400)]);

    $integrations = app(IntegrationService::class);
    $integrations->save('pagespeed', ['api_key' => 'AIza-test']);

    expect(config('seo.pagespeed.api_key'))->toBe('AIza-test')
        ->and($integrations->test('pagespeed')->ok)->toBeTrue()
        ->and($integrations->test('pagespeed')->ok)->toBeFalse();
});
