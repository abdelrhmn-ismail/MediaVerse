<?php

declare(strict_types=1);

use Modules\Core\Enums\SiteNiche;
use Modules\Markets\Services\MarketService;
use Modules\Newsroom\Ai\AiClient;
use Modules\Newsroom\Ai\AiClientFactory;
use Modules\Newsroom\Ai\AiReply;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Services\LiveNumbersService;
use Modules\Newsroom\Services\PerformanceService;
use Modules\Newsroom\Services\StyleLearningService;
use Modules\Newsroom\Support\EditDiff;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 17 step 9: writer upgrades. No real AI or price calls. */

function fakeUpgradeAi(array $answers): void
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

                    return new AiReply((string) array_shift($this->factory->answers), 100, 100, 'stop');
                }
            };
        }
    });
}

beforeEach(function () {
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance']);
    tenancy()->initialize($this->site);

    config()->set('newsroom.order', ['groq']);
    config()->set('newsroom.providers.groq', ['label' => 'Groq', 'url' => 'x', 'key' => 'k', 'models' => ['big'], 'daily_requests' => 0, 'daily_tokens' => 0, 'free' => true]);
    config()->set('markets.provider', 'demo');
});

it('lists what an editor changed, without the lines the platform adds', function () {
    $changes = EditDiff::changes(
        'Gold rises', '<p>Gold rose 2% today.</p><p>Analysts were surprised.</p>',
        'Gold climbs 2%', '<p>Gold rose 2% today, to $2,681.</p><p><strong>Read also:</strong> <a href="/x">X</a></p>',
    );

    expect($changes)->toBe([
        ['before' => 'Headline: Gold rises', 'after' => 'Headline: Gold climbs 2%'],
        ['before' => 'Gold rose 2% today.', 'after' => 'Gold rose 2% today, to $2,681.'],
        ['before' => 'Analysts were surprised.', 'after' => '(removed)'],
    ]);
});

it('flags prices far from the live Markets price', function () {
    app(SiteSettingsService::class)->save(['markets' => ['enabled' => true, 'ticker' => true, 'page' => true]]);
    $markets = app(MarketService::class);
    $markets->installDefaults();
    $markets->refresh();

    $bitcoin = (float) \Modules\Markets\Models\MarketInstrument::where('symbol', 'BTC/USD')->value('price');
    $live = app(LiveNumbersService::class);

    expect($live->check('<p>Bitcoin traded at $'.number_format($bitcoin * 0.8).' on Tuesday.</p>'))->toHaveCount(1)
        ->and($live->check('<p>Bitcoin traded at $'.number_format($bitcoin * 1.01).' after 3 days.</p>'))->toBe([])
        // Demo prices never go into a publication table.
        ->and($live->table('<p>Bitcoin rose.</p>'))->toBe('');
});

it('suggests style rules from repeated edits and adds the chosen ones to the style guide', function () {
    foreach (range(1, 3) as $i) {
        Story::create([
            'fingerprint' => "edited-{$i}", 'title' => "Story {$i}", 'status' => StoryStatus::Done, 'type' => ArticleType::News,
            'review_outcome' => 'edited', 'reviewed_at' => now()->subDays($i),
            'notes' => ['edits' => [['before' => 'Bitcoin rose to $90,000.', 'after' => 'Bitcoin rose 2% to $90,000.']]],
        ]);
    }

    fakeUpgradeAi(['{"rules": ["Give the % change next to every price."]}']);
    $learning = app(StyleLearningService::class);

    expect($learning->learn())->toBe(['Give the % change next to every price.'])
        ->and($learning->suggestions())->toHaveCount(1)
        ->and($learning->apply(['Give the % change next to every price.']))->toBe(1)
        ->and(app(SiteSettingsService::class)->get('newsroom.style_guide'))->toContain('- Give the % change next to every price.')
        ->and($learning->suggestions())->toBe([]);
});

it('needs a few edited articles before it suggests anything', function () {
    expect(app(StyleLearningService::class)->learn())->toBe([]);
});

it('says nothing to the planner without enough data', function () {
    expect(app(PerformanceService::class)->forPlanner())->toBe('');
});
