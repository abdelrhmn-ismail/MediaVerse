<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Modules\Analytics\Data\PageViewData;
use Modules\Analytics\Filament\Pages\Overview;
use Modules\Analytics\Filament\Widgets\ReportTableWidget;
use Modules\Analytics\Mail\WeeklySummaryMail;
use Modules\Analytics\Models\Event;
use Modules\Analytics\Models\PageView;
use Modules\Analytics\Services\RollupService;
use Modules\Analytics\Services\TrackingService;
use Modules\Analytics\Services\WeeklyReportService;

/** Phase 14: analytics pages in the site dashboard, goals from the site, weekly email. */
beforeEach(function () {
    config(['analytics.dispatch' => 'sync']);
    $this->withoutVite();
    $this->site = $this->createSite('finance');

    Route::middleware('site')->group(function () {
        Route::get('/_test/page', fn () => response('<html><body><a href="https://www.sec.gov/">SEC</a></body></html>'));
    });
});

function proPagesSite(callable $callback): mixed
{
    tenancy()->initialize(\App\Models\Tenant::find('finance'));
    $result = $callback();
    tenancy()->end();

    return $result;
}

function proPagesTraffic(): void
{
    $tracking = app(TrackingService::class);
    $day = CarbonImmutable::today()->subDay()->setTime(11, 0);

    foreach (['a', 'b'] as $i => $visitor) {
        $tracking->record(new PageViewData(
            uuid: (string) Str::uuid7(),
            url: 'http://finance.mediaverse.localhost/crypto',
            path: '/crypto',
            referrer: 'https://chatgpt.com/',
            userAgent: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36',
            ip: null,
            language: 'en',
            visitorCookie: $visitor,
            headers: [],
            siteHosts: ['finance.mediaverse.localhost'],
            occurredAt: $day->addMinutes($i),
            title: 'Crypto',
        ));
    }

    app(RollupService::class)->rollupDay($day);
}

it('opens every analytics page of a site dashboard', function () {
    proPagesSite(fn () => proPagesTraffic());

    $this->actingAs(User::factory()->superAdmin()->create());

    foreach (['overview', 'realtime', 'geography', 'time-on-site', 'behaviour', 'sources', 'technology', 'when', 'articles', 'goals'] as $page) {
        $this->get("http://admin.mediaverse.localhost/admin/site/finance/analytics/{$page}")->assertOk();
        tenancy()->end();
    }

    // Analytics pages are site screens, not platform ones.
    $this->get('http://admin.mediaverse.localhost/admin/analytics/overview')->assertNotFound();

    // The all-sites dashboard shows the sites side by side.
    $this->get('http://admin.mediaverse.localhost/admin')->assertOk()->assertSee('Sites side by side');
});

it('shows a report table for the page filter and downloads it as CSV', function () {
    proPagesSite(fn () => proPagesTraffic());
    $this->actingAs(User::factory()->superAdmin()->create());
    $this->openSiteDashboard($this->site);

    Livewire::test(ReportTableWidget::class, ['report' => 'ai_assistants', 'pageFilters' => ['period' => '7d', 'compare' => true]])
        ->assertSee('ChatGPT')
        ->call('download')
        ->assertFileDownloaded();

    Livewire::test(Overview::class)
        ->assertOk()
        ->set('filters.period', 'custom')
        ->set('filters.from', CarbonImmutable::today()->subDays(3)->toDateString())
        ->set('filters.to', CarbonImmutable::today()->toDateString())
        ->assertOk();
});

it('records outbound and share clicks from the browser and newsletter sign-ups as goals', function () {
    $ua = ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36'];
    $this->get('http://finance.mediaverse.localhost/_test/page', $ua)->assertOk();
    $uuid = proPagesSite(fn () => PageView::first()->uuid);

    $this->post('http://finance.mediaverse.localhost/_mv/event', ['id' => $uuid, 'n' => 'outbound_click', 'u' => 'https://www.sec.gov/'], $ua)->assertNoContent();
    $this->post('http://finance.mediaverse.localhost/_mv/event', ['id' => $uuid, 'n' => 'share_click', 'u' => 'WhatsApp'], $ua)->assertNoContent();
    $this->post('http://finance.mediaverse.localhost/_mv/event', ['id' => $uuid, 'n' => 'not_a_goal'], $ua)->assertSessionHasErrors('n');
    tenancy()->end();

    // A sign-up from the site counts as a goal of the reader's visit (found by the visitor cookie).
    $reader = '6f1c2a52-8a5e-4d55-9c55-3c1f0e7c2b11';
    $this->withCookie(config('analytics.visitor_cookie'), $reader)
        ->get('http://finance.mediaverse.localhost/_test/page', $ua);
    tenancy()->end();
    $this->withCookie(config('analytics.visitor_cookie'), $reader)
        ->from('http://finance.mediaverse.localhost/_test/page')
        ->post('http://finance.mediaverse.localhost/newsletter', ['email' => 'reader@example.com'], $ua)
        ->assertRedirect();
    tenancy()->end();

    proPagesSite(function () {
        expect(Event::where('name', 'outbound_click')->value('target'))->toBe('https://www.sec.gov/')
            ->and(Event::where('name', 'share_click')->value('target'))->toBe('WhatsApp')
            ->and(Event::where('name', 'newsletter_signup')->count())->toBe(1)
            ->and(Event::where('name', 'newsletter_signup')->value('path'))->toBe('/_test/page');
    });
});

it('records internal searches with their result count', function () {
    $this->get('http://finance.mediaverse.localhost/search?q=nothing+here', ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36'])->assertOk();
    tenancy()->end();

    proPagesSite(function () {
        $search = Event::where('name', 'search')->first();

        expect($search->target)->toBe('nothing here')
            ->and($search->value)->toBe(0);
    });
});

it('emails the weekly summary to the editors of each site', function () {
    Mail::fake();
    User::factory()->superAdmin()->create(['email' => 'boss@example.com']);
    User::factory()->create(['email' => 'editor@example.com']); // editor is the default role
    User::factory()->writer()->create(['email' => 'writer@example.com']);
    proPagesSite(fn () => proPagesTraffic());

    $sent = app(WeeklyReportService::class)->sendAll();

    expect($sent)->toBe(2);
    Mail::assertSent(WeeklySummaryMail::class, fn (WeeklySummaryMail $mail) => $mail->hasTo('boss@example.com') && $mail->summary['site'] === 'Finance');
    Mail::assertSent(WeeklySummaryMail::class, fn (WeeklySummaryMail $mail) => $mail->hasTo('editor@example.com'));
    Mail::assertNotSent(WeeklySummaryMail::class, fn (WeeklySummaryMail $mail) => $mail->hasTo('writer@example.com'));

    $summary = Mail::sent(WeeklySummaryMail::class)->first()->summary;
    expect($summary['kpis'][0]['label'])->toBe('Visitors')
        ->and($summary['kpis'][0]['value'])->toBe('2');
});
