<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Category;
use Modules\Core\Enums\SiteNiche;
use Modules\Markets\Services\MarketService;
use Modules\Newsroom\Ai\AiClient;
use Modules\Newsroom\Ai\AiClientFactory;
use Modules\Newsroom\Ai\AiReply;
use Modules\Newsroom\Enums\EventKind;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Event;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Services\DataDeskService;
use Modules\Newsroom\Services\EventFeedService;
use Modules\Newsroom\Services\EventService;
use Modules\Newsroom\Services\WriterService;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 17 step 5: data articles and the event calendar. No real AI, prices or calendar calls. */

function fakeDataAi(array $answers): void
{
    app()->instance(AiClientFactory::class, new class($answers) extends AiClientFactory
    {
        public function __construct(public array $answers)
        {
        }

        public function make(string $provider, array $config): AiClient
        {
            $factory = $this;

            return new class($factory) implements AiClient
            {
                public function __construct(public object $factory)
                {
                }

                public function chat(string $model, array $messages, int $maxTokens, bool $json): AiReply
                {
                    if ($this->factory->answers === []) {
                        throw new \Modules\Newsroom\Ai\AiException('Rate limited.', \Modules\Newsroom\Ai\AiException::RATE_LIMIT);
                    }

                    return new AiReply((string) array_shift($this->factory->answers), 300, 300, 'stop');
                }
            };
        }
    });
}

/** A report answer whose text uses these numbers. */
function reportAnswer(string $numbers): string
{
    $text = str_repeat('<p>Stocks moved today in a calm session for the main indices across the board. </p>', 12);

    return json_encode([
        'title' => 'Stocks end mixed', 'slug' => 'stocks-end-mixed', 'excerpt' => 'Mixed close.',
        'body_html' => "<h2>Key points</h2><ul><li>{$numbers}</li></ul>{$text}",
        'meta_title' => 'Stocks end mixed', 'meta_description' => 'Mixed close.', 'focus_keyword' => 'stock market today', 'tags' => ['Stocks'],
    ]);
}

beforeEach(function () {
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance']);
    tenancy()->initialize($this->site);

    config()->set('newsroom.unsplash.access_key', null);
    config()->set('newsroom.telegram.token', null);
    config()->set('newsroom.order', ['groq']);
    config()->set('newsroom.providers.groq', ['label' => 'Groq', 'url' => 'x', 'key' => 'k', 'models' => ['big'], 'daily_requests' => 0, 'daily_tokens' => 0, 'free' => true]);
    config()->set('markets.provider', 'demo');

    Category::firstOrCreate(['slug' => 'markets'], ['name' => 'Markets', 'is_active' => true]);
    Category::firstOrCreate(['slug' => 'central-banks'], ['name' => 'Central banks', 'is_active' => true]);

    $settings = app(SiteSettingsService::class);
    $settings->save(['markets' => ['enabled' => true, 'ticker' => true, 'page' => true], 'newsroom' => ['enabled' => true, 'mode' => 'auto', 'data_articles' => ['market_close']]]);

    $markets = app(MarketService::class);
    $markets->installDefaults();
    $markets->refresh();
});

it('builds the market close table from the data and keeps demo prices as a draft', function () {
    fakeDataAi([reportAnswer('S&P 500 up today')]);

    $result = app(DataDeskService::class)->run(CarbonImmutable::now('UTC'), ['market_close'], true);

    expect($result['written'])->toHaveCount(1);

    $story = Story::where('lane', WriterService::DATA_LANE)->firstOrFail();
    expect($story->status)->toBe(StoryStatus::Held)
        ->and($story->error)->toContain('Demo prices')
        ->and($story->article->status)->toBe(ArticleStatus::Draft)
        ->and($story->article->body)->toContain('<h2>The numbers</h2>')->toContain('S&amp;P 500')
        ->and($story->article->category->slug)->toBe('markets');

    // One a day.
    expect(app(DataDeskService::class)->run(CarbonImmutable::now('UTC'), ['market_close'], true)['skipped'])->toHaveKey('market_close');
});

it('finds numbers that are not in the data', function () {
    $desk = app(DataDeskService::class);
    $data = ['rows' => [['name' => 'S&P 500', 'symbol' => 'SPX', 'price' => '6,137.09', 'change' => '+23.17', 'change_percent' => '+0.38%']]];
    $now = CarbonImmutable::parse('2026-12-09 21:30', 'UTC');

    expect($desk->unknownNumbers(['title' => 'S&P 500 rises', 'excerpt' => '', 'body' => '<p>Up 23.17 points (0.4%) to 6,137.09 on December 9, 2026, three of 5 sectors.</p>'], $data, $now))->toBe([])
        ->and($desk->unknownNumbers(['title' => 'S&P 500 rises', 'excerpt' => '', 'body' => '<p>Up 31.5 points to 6,200.</p>'], $data, $now))->toBe(['31.5', '6,200']);
});

it('waits for the time and skips weekends', function () {
    $desk = app(DataDeskService::class);

    expect($desk->run(CarbonImmutable::parse('2026-12-09 15:00', 'UTC'))['skipped']['market_close'])->toContain('21:20')
        ->and($desk->run(CarbonImmutable::parse('2026-12-12 22:00', 'UTC'))['skipped']['market_close'])->toContain('weekends');
});

it('plans a preview a day before and a news piece on the day, inside publishing hours', function () {
    $events = app(EventService::class);
    $now = CarbonImmutable::parse('2026-12-09 10:00', 'UTC');
    $event = $events->create(['title' => 'Fed interest rate decision', 'kind' => EventKind::CentralBank->value, 'starts_at' => '2026-12-10 19:00', 'keywords' => ['Fed']]);

    $planned = $events->plan($now);
    $preview = Story::findOrFail($event->fresh()->preview_story_id);

    expect($planned['previews'])->toBe(1)
        ->and($preview->lane)->toBe(WriterService::PREVIEW_LANE)
        ->and($preview->status)->toBe(StoryStatus::Planned)
        ->and($preview->publish_at->format('Y-m-d H:i'))->toBe('2026-12-09 19:00')
        ->and($preview->category->slug)->toBe('central-banks');

    // Planned once only.
    expect($events->plan($now)['previews'])->toBe(0);

    $onTheDay = $events->plan(CarbonImmutable::parse('2026-12-10 18:45', 'UTC'));
    $result = Story::findOrFail($event->fresh()->result_story_id);

    expect($onTheDay['results'])->toBe(1)
        ->and($result->lane)->toBe(WriterService::RESULT_LANE)
        ->and($result->publish_at->format('H:i'))->toBe('20:30');
});

it('reads FRED reports and Finnhub earnings', function () {
    Http::fake([
        'api.stlouisfed.org/*' => Http::response(['release_dates' => [
            ['release_id' => 10, 'release_name' => 'Consumer Price Index', 'date' => '2026-12-15'],
            ['release_id' => 999, 'release_name' => 'Some small survey', 'date' => '2026-12-16'],
        ]]),
        'finnhub.io/*' => Http::response(['earningsCalendar' => [
            ['date' => '2027-01-28', 'hour' => 'amc', 'quarter' => 4, 'year' => 2026, 'epsEstimate' => 2.35, 'symbol' => 'AAPL'],
        ]]),
    ]);

    config()->set('newsroom.events.fred_key', 'k');
    config()->set('newsroom.events.finnhub_key', 'k');
    app(SiteSettingsService::class)->save(['newsroom' => ['event_feeds' => ['fred', 'finnhub']]]);

    $result = app(EventService::class)->import(CarbonImmutable::parse('2026-12-09'));
    $cpi = Event::where('source', 'fred')->firstOrFail();

    expect($result['added'])->toBeGreaterThanOrEqual(2)
        ->and($cpi->title)->toBe('US CPI inflation report')
        ->and($cpi->starts_at->format('H:i'))->toBe('13:30')
        ->and(Event::where('source', 'finnhub')->value('title'))->toContain('Apple (AAPL) Q4 2026 earnings');

    // Read again: nothing new.
    expect(app(EventService::class)->import(CarbonImmutable::parse('2026-12-09'))['added'])->toBe(0);
});

it('keeps only the known FRED reports', function () {
    Http::fake(['api.stlouisfed.org/*' => Http::response(['release_dates' => [['release_id' => 1, 'release_name' => 'Unknown', 'date' => '2026-12-15']]])]);

    expect(app(EventFeedService::class)->fred('k', CarbonImmutable::now(), CarbonImmutable::now()->addDays(30)))->toBe([]);
});
