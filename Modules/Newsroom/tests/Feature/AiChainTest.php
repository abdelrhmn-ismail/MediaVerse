<?php

declare(strict_types=1);

use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Ai\AiClient;
use Modules\Newsroom\Ai\AiClientFactory;
use Modules\Newsroom\Ai\AiException;
use Modules\Newsroom\Ai\AiReply;
use Modules\Newsroom\Ai\NoAiAvailableException;
use Modules\Newsroom\Models\AiUsage;
use Modules\Newsroom\Models\Run;
use Modules\Newsroom\Services\AiService;
use Modules\Newsroom\Services\NewsroomService;

/** Phase 15: the free AI chain falls back from one provider to the next. No real API calls. */

/**
 * Fake clients: each "provider:model" answers with the next item of its script
 * (a string = the answer, an AiException = a failure).
 */
function fakeAi(array $scripts): void
{
    app()->instance(AiClientFactory::class, new class($scripts) extends AiClientFactory
    {
        public function __construct(public array $scripts)
        {
        }

        public function make(string $provider, array $config): AiClient
        {
            $factory = $this;

            return new class($provider, $factory) implements AiClient
            {
                public function __construct(public string $provider, public object $factory)
                {
                }

                public function chat(string $model, array $messages, int $maxTokens, bool $json): AiReply
                {
                    $item = array_shift($this->factory->scripts["{$this->provider}:{$model}"]);

                    if ($item instanceof AiException) {
                        throw $item;
                    }

                    return new AiReply((string) $item, 100, 50, 'stop');
                }
            };
        }
    });
}

beforeEach(function () {
    config()->set('newsroom.order', ['groq', 'openrouter', 'gemini']);
    config()->set('newsroom.providers.groq', ['label' => 'Groq', 'url' => 'x', 'key' => 'k', 'models' => ['big', 'small'], 'daily_requests' => 2, 'daily_tokens' => 0, 'free' => true]);
    config()->set('newsroom.providers.openrouter', ['label' => 'OpenRouter', 'url' => 'x', 'key' => '', 'models' => ['free'], 'daily_requests' => 50, 'daily_tokens' => 0, 'free' => true]);
    config()->set('newsroom.providers.gemini', ['label' => 'Gemini', 'url' => 'x', 'key' => 'k', 'models' => ['flash'], 'daily_requests' => 0, 'daily_tokens' => 0, 'free' => true]);
});

it('uses the first provider and counts its use', function () {
    fakeAi(['groq:big' => ['{"title":"Hello"}']]);

    $result = app(AiService::class)->json('write', 'system', 'user');

    expect($result->data)->toBe(['title' => 'Hello'])
        ->and($result->modelKey())->toBe('groq:big')
        ->and(AiUsage::where('provider', 'groq')->where('model', 'big')->value('requests'))->toBe(1);
});

it('moves to the next model and rests the one that hit a rate limit', function () {
    fakeAi([
        'groq:big' => [new AiException('HTTP 429', AiException::RATE_LIMIT, 60)],
        'groq:small' => ['Sure! ```json {"ok": true} ```'],
    ]);

    $result = app(AiService::class)->json('write', 'system', 'user');

    expect($result->modelKey())->toBe('groq:small')
        ->and($result->data)->toBe(['ok' => true])
        ->and(AiUsage::where('model', 'big')->first()->isResting())->toBeTrue();
});

it('skips providers without a key and models over their daily allowance', function () {
    AiUsage::create(['date' => today()->toDateString(), 'provider' => 'groq', 'model' => 'big', 'requests' => 2]);
    AiUsage::create(['date' => today()->toDateString(), 'provider' => 'groq', 'model' => 'small', 'requests' => 2]);
    fakeAi(['gemini:flash' => ['{"from":"gemini"}']]);

    expect(app(AiService::class)->json('write', 'system', 'user')->modelKey())->toBe('gemini:flash');
});

it('tries another model when an answer is not JSON, and asks a different model for the check', function () {
    fakeAi([
        'groq:big' => ['not json at all'],
        'groq:small' => ['{"checked": true}'],
    ]);

    $ai = app(AiService::class);

    expect($ai->json('write', 's', 'u')->modelKey())->toBe('groq:small');

    fakeAi(['groq:big' => ['{"a":1}'], 'groq:small' => ['{"b":2}']]);

    expect($ai->json('check', 's', 'u', preferNot: ['groq:big'])->modelKey())->toBe('groq:small');
});

it('says so when no provider can answer', function () {
    fakeAi([
        'groq:big' => [new AiException('down', AiException::UNAVAILABLE)],
        'groq:small' => [new AiException('bad key', AiException::AUTH)],
        'gemini:flash' => [new AiException('down', AiException::UNAVAILABLE)],
    ]);

    app(AiService::class)->json('write', 's', 'u');
})->throws(NoAiAvailableException::class);

it('logs every call in the site database and creates the desk author once', function () {
    $site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance']);
    fakeAi(['groq:big' => [new AiException('HTTP 503', AiException::UNAVAILABLE)], 'groq:small' => ['{"x":1}']]);

    $site->run(function () {
        app(AiService::class)->json('write', 's', 'u', context: ['story_id' => 7]);

        expect(Run::count())->toBe(2)
            ->and(Run::where('status', 'ok')->first()->story_id)->toBe(7);

        $desk = app(NewsroomService::class)->deskAuthor();

        expect($desk->name)->toBe('Finance Desk')
            ->and(app(NewsroomService::class)->deskAuthor()->id)->toBe($desk->id);
    });
});
