<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Modules\Analytics\Data\DateRange;
use Modules\Analytics\Data\PageViewData;
use Modules\Analytics\Enums\EventType;
use Modules\Analytics\Enums\SourceType;
use Modules\Analytics\Models\DailyGoal;
use Modules\Analytics\Models\DailySearch;
use Modules\Analytics\Models\DailyStat;
use Modules\Analytics\Models\Event;
use Modules\Analytics\Services\RollupService;
use Modules\Analytics\Services\SiteReportService;
use Modules\Analytics\Services\TrackingService;
use Modules\Analytics\Services\TrafficSourceClassifier;
use Modules\Analytics\Support\EngagementBuckets;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;

/** Phase 14: full visitor analysis (roll-ups, sources, goals, searches, reports). */
function proPageView(string $path, string $visitor, ?string $referrer, CarbonImmutable $at, array $extra = []): PageViewData
{
    return new PageViewData(...array_merge([
        'uuid' => (string) Str::uuid7(),
        'url' => 'http://finance.mediaverse.localhost'.$path,
        'path' => $path,
        'referrer' => $referrer,
        'userAgent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36',
        'ip' => null,
        'language' => 'en',
        'visitorCookie' => $visitor,
        'headers' => [],
        'siteHosts' => ['finance.mediaverse.localhost'],
        'occurredAt' => $at,
    ], $extra));
}

function proClassify(?string $referrer, string $query = ''): array
{
    return app(TrafficSourceClassifier::class)->classify(proPageView('/crypto'.($query !== '' ? '?'.$query : ''), 'x', $referrer, CarbonImmutable::now(), [
        'url' => 'http://finance.mediaverse.localhost/crypto'.($query !== '' ? '?'.$query : ''),
        'path' => '/crypto',
    ]));
}

it('recognises AI assistants, Google News and Google Discover', function () {
    $chatgpt = proClassify('https://chatgpt.com/');
    expect($chatgpt['source_type'])->toBe(SourceType::Ai)
        ->and($chatgpt['source_name'])->toBe('ChatGPT')
        ->and(proClassify('https://www.perplexity.ai/search?q=x')['source_name'])->toBe('Perplexity')
        ->and(proClassify('https://gemini.google.com/app')['source_type'])->toBe(SourceType::Ai);

    // ChatGPT tags its links with utm_source=chatgpt.com and no medium.
    $tagged = proClassify(null, 'utm_source=chatgpt.com');
    expect($tagged['source_type'])->toBe(SourceType::Ai)->and($tagged['source_name'])->toBe('ChatGPT');

    // A real campaign that only uses the name stays a campaign.
    expect(proClassify(null, 'utm_source=chatgpt.com&utm_medium=cpc&utm_campaign=x')['source_type'])->toBe(SourceType::Campaign);

    $news = proClassify('https://news.google.com/');
    expect($news['source_type'])->toBe(SourceType::News)->and($news['source_name'])->toBe('Google News');

    $discover = proClassify('android-app://com.google.android.googlequicksearchbox/');
    expect($discover['source_type'])->toBe(SourceType::News)->and($discover['source_name'])->toBe('Google Discover');

    // Plain Google is still a search engine.
    expect(proClassify('https://www.google.com/')['source_type'])->toBe(SourceType::Search);
});

it('works out ranges, previous periods and medians', function () {
    CarbonImmutable::setTestNow('2026-12-07 12:00:00');

    $range = DateRange::fromFilters(['period' => '7d']);
    expect($range->from->toDateString())->toBe('2026-12-01')
        ->and($range->to->toDateString())->toBe('2026-12-07')
        ->and($range->previous()->from->toDateString())->toBe('2026-11-24')
        ->and($range->previous()->to->toDateString())->toBe('2026-11-30')
        ->and($range->compare)->toBeTrue();

    $custom = DateRange::fromFilters(['period' => 'custom', 'from' => '2026-11-01', 'to' => '2030-01-01', 'compare' => false]);
    expect($custom->to->toDateString())->toBe('2026-12-07') // not after today
        ->and($custom->days())->toBe(37)
        ->and($custom->compare)->toBeFalse()
        ->and(DateRange::fromFilters(['period' => 'nonsense'])->days())->toBe(28);

    // 10 visits: 4 under 10 s, 6 between 10 and 30 s: the median is in the second bucket.
    expect(EngagementBuckets::median(['time_0_10' => 4, 'time_10_30' => 6]))->toBe(13)
        ->and(EngagementBuckets::median([]))->toBe(0);

    CarbonImmutable::setTestNow();
});

it('rolls up sources, screens, hours, scroll depth, time buckets and next pages', function () {
    tenancy()->initialize($this->createSite('finance'));
    $tracking = app(TrackingService::class);
    $day = CarbonImmutable::yesterday()->setTime(9, 15);

    // Visitor A from ChatGPT reads two pages; visitor B comes from a tagged campaign link and leaves.
    $first = $tracking->record(proPageView('/crypto', 'a', 'https://chatgpt.com/', $day));
    $second = $tracking->record(proPageView('/crypto/btc', 'a', 'http://finance.mediaverse.localhost/crypto', $day->addMinutes(2)));
    $tracking->record(proPageView('/markets', 'b', 'https://news.google.com/', $day->addMinutes(5), ['url' => 'http://finance.mediaverse.localhost/markets?utm_source=gn&utm_medium=news&utm_campaign=dec']));

    $tracking->recordEngagement($first->uuid, 45, 80, 390, 844);
    $tracking->recordEngagement($second->uuid, 200, 100);

    app(RollupService::class)->rollupDay($day);

    $stat = fn (string $dimension, string $value = '') => DailyStat::where('dimension', $dimension)->where('value', $value)->first();

    expect((int) $stat('source_type', 'ai')->visits)->toBe(1)
        ->and((int) $stat('ai_assistant', 'ChatGPT')->visits)->toBe(1)
        ->and((int) $stat('utm', 'gn / news / dec')->visits)->toBe(1)
        ->and((int) $stat('screen_size', 'Phone (under 576 px)')->visits)->toBe(1)
        ->and((int) $stat('screen', '390x844')->visits)->toBe(1)
        ->and((int) $stat('hour', '9')->visits)->toBe(2);

    // Page views: 45 s (30 s–1 min) and 200 s (3+ min) read; one page not measured (0–10 s).
    $pages = $stat('page_total');
    expect((int) $pages->page_views)->toBe(3)
        ->and((int) $pages->scroll_75)->toBe(2)
        ->and((int) $pages->scroll_100)->toBe(1)
        ->and((int) $pages->time_0_10)->toBe(1)
        ->and((int) $pages->time_30_60)->toBe(1)
        ->and((int) $pages->time_180_plus)->toBe(1);

    // Visit buckets on the total row: A read 245 s, B 0 s.
    $total = $stat('total');
    expect((int) $total->time_180_plus)->toBe(1)->and((int) $total->time_0_10)->toBe(1);

    expect((int) $stat('next_page', '/crypto → /crypto/btc')->page_views)->toBe(1);
});

it('records searches and goals and rolls them up per source and article', function () {
    tenancy()->initialize($this->createSite('finance'));
    $tracking = app(TrackingService::class);
    $day = CarbonImmutable::yesterday()->setTime(10, 0);

    $category = Category::query()->forceCreate(['name' => 'Crypto', 'slug' => 'crypto']);
    $article = Article::query()->forceCreate(['category_id' => $category->id, 'title' => 'BTC tops 100k', 'slug' => 'btc-tops-100k', 'status' => 'published', 'published_at' => now()->subDay()]);

    $view = $tracking->record(proPageView('/crypto/btc-tops-100k', 'a', 'https://www.google.com/', $day, [
        'pageType' => 'article', 'viewableType' => $article->getMorphClass(), 'viewableId' => $article->id, 'title' => 'BTC tops 100k',
    ]));
    $tracking->record(proPageView('/search', 'a', null, $day->addMinute(), ['searchTerm' => 'Bitcoin ETF', 'searchResults' => 0]));
    $tracking->record(proPageView('/search', 'b', null, $day->addMinutes(2), ['searchTerm' => 'bitcoin etf', 'searchResults' => 3]));

    expect($tracking->recordClientGoal($view->uuid, EventType::ShareClick, 'X', $day->addSeconds(30)))->toBeTrue()
        ->and($tracking->recordClientGoal($view->uuid, EventType::OutboundClick, 'https://www.sec.gov/', $day->addSeconds(40)))->toBeTrue()
        ->and($tracking->recordClientGoal($view->uuid, EventType::Search, 'x'))->toBeFalse() // not a browser goal
        ->and($tracking->recordClientGoal((string) Str::uuid7(), EventType::ShareClick, 'X'))->toBeFalse(); // unknown page view

    expect(Event::where('name', 'share_click')->first()->viewable_id)->toBe($article->id)
        ->and(Event::where('name', 'share_click')->first()->source_type)->toBe('search');

    app(RollupService::class)->rollupDay($day);

    $search = DailySearch::where('term', 'bitcoin etf')->first();
    expect($search->searches)->toBe(2)
        ->and($search->zero_result_searches)->toBe(1)
        ->and($search->results)->toBe(3);

    expect(DailyGoal::where('dimension', 'total')->where('goal', 'share_click')->value('events'))->toBe(1)
        ->and(DailyGoal::where('dimension', 'source_type')->where('goal', 'outbound_click')->value('value'))->toBe('search')
        ->and(DailyGoal::where('dimension', 'article')->where('goal', 'share_click')->value('value'))->toBe((string) $article->id);

    // Articles grouped by category for "time per category".
    expect((int) DailyStat::where('dimension', 'article_category')->where('value', (string) $category->id)->value('page_views'))->toBe(1)
        ->and(DailyStat::where('dimension', 'article_category')->value('label'))->toBe('Crypto')
        ->and((int) DailyStat::where('dimension', 'article_source')->where('value', $article->id.'|search')->value('page_views'))->toBe(1);
});

it('builds the reports for a range with the previous period', function () {
    tenancy()->initialize($this->createSite('finance'));
    $tracking = app(TrackingService::class);
    $rollup = app(RollupService::class);

    // Previous week: 1 visit from Google. This week: 3 visits from Google, 1 direct.
    $before = CarbonImmutable::today()->subDays(10)->setTime(8, 0);
    $tracking->record(proPageView('/', 'old', 'https://www.google.com/', $before));
    $rollup->rollupDay($before);

    $now = CarbonImmutable::today()->subDays(2)->setTime(8, 0);
    foreach (['a', 'b', 'c'] as $i => $visitor) {
        $tracking->record(proPageView('/crypto', $visitor, 'https://www.google.com/', $now->addMinutes($i)));
    }
    $tracking->record(proPageView('/crypto', 'd', null, $now->addMinutes(10)));
    $rollup->rollupDay($now);

    $reports = app(SiteReportService::class);
    $range = new DateRange(CarbonImmutable::today()->subDays(6), CarbonImmutable::today()->subDay());

    $overview = $reports->overview($range);
    expect($overview['current']['visits'])->toBe(4)
        ->and($overview['previous']['visits'])->toBe(1)
        ->and($overview['current']['bounce_rate'])->toBe(100.0)
        ->and($overview['labels'])->toHaveCount(6);

    $sources = collect($reports->table('source_types', $range)['rows'])->keyBy('_value');
    expect($sources['search']['visits'])->toBe(3)
        ->and($sources['search']['share'])->toBe(75.0)
        ->and($sources['search']['change'])->toBe(200.0)
        ->and($sources['search']['name'])->toBe('Search engines');

    $heatmap = $reports->heatmap($range);
    expect($heatmap['max'])->toBeGreaterThan(0.0)
        ->and($heatmap['bestHours'][0]['hour'])->toBe(8);

    $csv = \Illuminate\Testing\TestResponse::fromBaseResponse($reports->csv('source_types', $range))->streamedContent();
    expect($csv)->toContain('Source,Visits,"Share (%)"')->toContain('"Search engines",3');

    // Without "compare" there is no change column.
    $plain = $reports->table('source_types', new DateRange($range->from, $range->to, compare: false));
    expect($plain['columns'])->not->toHaveKey('change');
});
