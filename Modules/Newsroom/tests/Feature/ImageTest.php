<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Newsroom\Ai\AiClient;
use Modules\Newsroom\Ai\AiClientFactory;
use Modules\Newsroom\Ai\AiReply;
use Modules\Newsroom\Services\ImageService;

/** Phase 15 step 7: Unsplash photos chosen by the AI. No real Unsplash or AI calls. */

function fakeImageAi(string $answer, array &$asked): void
{
    app()->instance(AiClientFactory::class, new class($answer, $asked) extends AiClientFactory
    {
        public function __construct(public string $answer, public array &$asked)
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
                    $this->factory->asked[] = $messages;

                    return new AiReply($this->factory->answer, 300, 50, 'stop');
                }
            };
        }
    });
}

function unsplashPhoto(string $id, int $width, int $height, string $description): array
{
    return [
        'id' => $id,
        'width' => $width,
        'height' => $height,
        'description' => $description,
        'alt_description' => $description,
        'urls' => ['regular' => "https://images.unsplash.com/{$id}?w=1080", 'small' => "https://images.unsplash.com/{$id}?w=400"],
        'links' => ['download_location' => "https://api.unsplash.com/photos/{$id}/download"],
        'user' => ['name' => 'Jane Doe', 'links' => ['html' => 'https://unsplash.com/@jane']],
    ];
}

beforeEach(function () {
    config()->set('newsroom.unsplash', ['access_key' => 'test-key', 'app_name' => 'mediaverse']);
    config()->set('newsroom.order', ['groq']);
    config()->set('newsroom.providers.groq', ['label' => 'Groq', 'url' => 'x', 'key' => 'k', 'models' => ['big'], 'daily_requests' => 0, 'daily_tokens' => 0, 'free' => true]);

    Http::fake([
        'api.unsplash.com/search/*' => Http::response(['results' => [
            unsplashPhoto('narrow', 1200, 800, 'too small'),
            unsplashPhoto('tall', 2000, 3000, 'portrait'),
            unsplashPhoto('forms', 4000, 2600, 'tax forms and a calculator on a desk'),
            unsplashPhoto('coins', 5000, 3300, 'a stack of coins'),
        ]]),
        'api.unsplash.com/photos/*' => Http::response(['url' => 'x']),
    ]);
});

it('picks the photo the AI chose, with credit, link and alt text, and counts the download', function () {
    $asked = [];
    fakeImageAi('{"choice": 1, "alt": "Tax forms and a calculator", "caption": "Tax season paperwork (illustration)."}', $asked);

    $result = app(ImageService::class)->find('IRS raises 2027 tax brackets', ['tax brackets'], 1);

    expect($result['image'])->toBe([
        'url' => 'https://images.unsplash.com/forms?w=1080',
        'alt' => 'Tax forms and a calculator',
        'caption' => 'Tax season paperwork (illustration).',
        'credit' => 'Photo by Jane Doe on Unsplash',
        'credit_url' => 'https://unsplash.com/@jane?utm_source=mediaverse&utm_medium=referral',
    ])
        // Narrow and portrait photos are never offered; without a model that sees images, the AI reads the descriptions.
        ->and($asked[0][1]['content'])->toBeString()->toContain('[1] tax forms')->not->toContain('too small')->not->toContain('portrait');

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/photos/forms/download')
        && $request->header('Authorization') === ['Client-ID test-key']);
});

it('sends the pictures to a model that sees images', function () {
    config()->set('newsroom.providers.groq.vision', ['big']);
    Http::fake(['images.unsplash.com/*' => Http::response('jpeg-bytes', 200, ['Content-Type' => 'image/jpeg'])]);
    $asked = [];
    fakeImageAi('{"choice": 2, "alt": "Coins", "caption": "Coins."}', $asked);

    $result = app(ImageService::class)->find('Savings rates fall', ['savings'], 1);

    expect($result['image']['url'])->toBe('https://images.unsplash.com/coins?w=1080')
        ->and($asked[0][1]['content'])->toBeArray()->toHaveCount(3)
        ->and($asked[0][1]['content'][1]['image_url']['url'])->toBe('data:image/jpeg;base64,'.base64_encode('jpeg-bytes'));
});

it('uses no photo when none fits or Unsplash is not set up', function () {
    $asked = [];
    fakeImageAi('{"choice": 0}', $asked);

    expect(app(ImageService::class)->find('Fed holds rates', ['fed'], 1)['image'])->toBeNull();

    config()->set('newsroom.unsplash.access_key', null);

    expect(app(ImageService::class)->find('Fed holds rates', ['fed'], 1))
        ->image->toBeNull()
        ->reason->toContain('Unsplash is not set up');
});

it('falls back to later keywords when earlier specific queries return zero results', function () {
    Http::swap(new \Illuminate\Http\Client\Factory(app('events')));
    Http::preventStrayRequests();
    Http::fake([
        'api.unsplash.com/search/*' => function (Request $request) {
            return str_contains($request->url(), 'query=commercial+real+estate') || str_contains($request->url(), 'query=commercial%20real%20estate')
                ? Http::response(['results' => [unsplashPhoto('tower', 3000, 2000, 'downtown office tower')]])
                : Http::response(['results' => []]);
        },
        'api.unsplash.com/photos/*' => Http::response(['url' => 'x']),
    ]);

    $asked = [];
    fakeImageAi('{"choice": 1, "alt": "Downtown office tower", "caption": "An office tower (illustration)."}', $asked);

    $result = app(ImageService::class)->find(
        'Frontline Realty Capital buys historic 110 Sutter for $15.2M',
        ['110 Sutter', 'commercial real estate'],
        1,
    );

    expect($result['image']['url'])->toBe('https://images.unsplash.com/tower?w=1080')
        ->and($asked)->toHaveCount(1);
});

it('asks the AI for visual stock-photo queries when all literal searches return zero photos', function () {
    Http::swap(new \Illuminate\Http\Client\Factory(app('events')));
    Http::preventStrayRequests();
    Http::fake([
        'api.unsplash.com/search/*' => function (Request $request) {
            return str_contains($request->url(), 'san%20francisco%20office') || str_contains($request->url(), 'san+francisco+office')
                ? Http::response(['results' => [unsplashPhoto('sf', 3200, 2000, 'San Francisco downtown office building')]])
                : Http::response(['results' => []]);
        },
        'api.unsplash.com/photos/*' => Http::response(['url' => 'x']),
    ]);

    $asked = [];
    $answers = [
        '{"queries": ["san francisco office building", "downtown skyline"]}',
        '{"choice": 1, "alt": "San Francisco office building", "caption": "San Francisco Financial District (illustration)."}',
    ];
    app()->instance(AiClientFactory::class, new class($answers, $asked) extends AiClientFactory
    {
        public function __construct(public array $answers, public array &$asked)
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
                    $this->factory->asked[] = $messages;

                    return new AiReply((string) array_shift($this->factory->answers), 200, 40, 'stop');
                }
            };
        }
    });

    $result = app(ImageService::class)->find(
        'Frontline Realty Capital buys historic 110 Sutter for $15.2M',
        ['110 Sutter'],
        1,
    );

    expect($result['image']['url'])->toBe('https://images.unsplash.com/sf?w=1080')
        ->and($asked)->toHaveCount(2);
});
