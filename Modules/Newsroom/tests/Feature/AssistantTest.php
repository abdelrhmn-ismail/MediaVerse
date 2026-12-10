<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Ai\AiClient;
use Modules\Newsroom\Ai\AiClientFactory;
use Modules\Newsroom\Ai\AiException;
use Modules\Newsroom\Ai\AiReply;
use Modules\Newsroom\Services\AssistantService;
use Modules\Newsroom\Services\ControlRoomService;

/** Phase 15 step 9: the AI assistant of a site's dashboard. Fake AI answers, no real calls. */

/** Every AI call answers with the next item of $answers. */
function fakeAssistantAi(array $answers): void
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
                        throw new AiException('Rate limited.', AiException::RATE_LIMIT);
                    }

                    return new AiReply((string) array_shift($this->factory->answers), 200, 50, 'stop');
                }
            };
        }
    });
}

function assistantAction(string $tool, array $args = [], string $reply = 'On it.'): string
{
    return json_encode(['reply' => $reply, 'action' => ['tool' => $tool, 'args' => (object) $args]]);
}

beforeEach(function () {
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance']);
    tenancy()->initialize($this->site);

    config()->set('newsroom.order', ['groq']);
    config()->set('newsroom.providers.groq', ['label' => 'Groq', 'url' => 'x', 'key' => 'k', 'models' => ['big'], 'daily_requests' => 0, 'daily_tokens' => 0, 'free' => true]);

    $this->markets = Category::firstOrCreate(['slug' => 'markets'], ['name' => 'Markets', 'is_active' => true]);
    $this->editor = User::factory()->create();
    $this->writer = User::factory()->writer()->create();
});

it('runs a tool: creates a sub-category under its parent', function () {
    fakeAssistantAi([assistantAction('create_category', ['name' => 'ETFs', 'parent' => 'markets'])]);

    $answer = app(AssistantService::class)->ask('create a sub-category ETFs under Markets', [], $this->editor->id);

    $category = Category::where('name', 'ETFs')->first();

    expect($answer['error'])->toBeNull()
        ->and($answer['pending'])->toBeNull()
        ->and($answer['reply'])->toBe('On it.')
        ->and($answer['result'])->toContain('ETFs')
        ->and($category)->not->toBeNull()
        ->and($category->parent_id)->toBe($this->markets->id);
});

it('does not create a near duplicate category', function () {
    Category::create(['name' => 'ETF', 'slug' => 'etf', 'parent_id' => $this->markets->id, 'is_active' => true]);
    fakeAssistantAi([assistantAction('create_category', ['name' => 'ETFs', 'parent' => 'Markets'])]);

    $answer = app(AssistantService::class)->ask('add ETFs under Markets', [], $this->editor->id);

    expect($answer['error'])->not->toBeNull()
        ->and(Category::where('name', 'ETFs')->exists())->toBeFalse();
});

it('asks for a click before publishing, and publishes on confirm', function () {
    $article = app(ArticleService::class)->create([
        'title' => 'Bitcoin tops 100k',
        'body' => '<p>Text.</p>',
        'status' => ArticleStatus::Draft,
        'category_id' => $this->markets->id,
    ]);
    fakeAssistantAi([assistantAction('publish_article', ['article' => 'bitcoin 100k'])]);

    $assistant = app(AssistantService::class);
    $answer = $assistant->ask('publish the bitcoin post', [], $this->editor->id);

    expect($answer['pending'])->not->toBeNull()
        ->and($answer['pending']['tool'])->toBe('publish_article')
        ->and($answer['pending']['args'])->toBe(['article' => $article->id])
        ->and($article->fresh()->status)->toBe(ArticleStatus::Draft);

    $done = $assistant->confirm($answer['pending'], $this->editor->id);

    expect($done['error'])->toBeNull()
        ->and($done['result'])->toContain('Bitcoin tops 100k')
        ->and($article->fresh()->status)->toBe(ArticleStatus::Published);
});

it('does not let a writer pause the newsroom, even with a confirmed action', function () {
    $room = app(ControlRoomService::class);
    $room->setEnabled(true);
    fakeAssistantAi([assistantAction('pause_newsroom')]);

    $assistant = app(AssistantService::class);
    $answer = $assistant->ask("pause today's plan", [], $this->writer->id);

    expect($answer['pending'])->toBeNull()
        ->and($answer['error'])->toBe(__('newsroom.assistant.errors.not_allowed'))
        ->and($assistant->confirm(['tool' => 'pause_newsroom', 'args' => []], $this->writer->id)['error'])->toBe(__('newsroom.assistant.errors.not_allowed'))
        ->and($room->isEnabled())->toBeTrue();

    // An editor may, after the click.
    fakeAssistantAi([assistantAction('pause_newsroom')]);
    $pending = app(AssistantService::class)->ask("pause today's plan", [], $this->editor->id)['pending'];
    app(AssistantService::class)->confirm($pending, $this->editor->id);

    expect($room->isEnabled())->toBeFalse();
});

it('rejects an unknown tool and changes nothing', function () {
    fakeAssistantAi([assistantAction('delete_everything', ['confirm' => true])]);

    $answer = app(AssistantService::class)->ask('wipe the site', [], $this->editor->id);

    expect($answer['error'])->toContain('delete_everything')
        ->and($answer['result'])->toBeNull()
        ->and($answer['pending'])->toBeNull()
        ->and(app(AssistantService::class)->confirm(['tool' => 'delete_everything', 'args' => []], $this->editor->id)['error'])->not->toBeNull();
});

it('asks back when the article is ambiguous', function () {
    foreach (['Gold price rises', 'Gold price falls'] as $title) {
        app(ArticleService::class)->create(['title' => $title, 'body' => '<p>Text.</p>', 'status' => ArticleStatus::Draft, 'category_id' => $this->markets->id]);
    }
    fakeAssistantAi([assistantAction('archive_article', ['article' => 'gold price'])]);

    $answer = app(AssistantService::class)->ask('archive the gold price article', [], $this->editor->id);

    expect($answer['pending'])->toBeNull()
        ->and($answer['error'])->toContain('Gold price rises')
        ->and(Article::where('status', ArticleStatus::Archived)->count())->toBe(0);
});

it('answers without an action', function () {
    fakeAssistantAi(['{"reply": "Which category should it go under?", "action": null}']);

    $answer = app(AssistantService::class)->ask('make a new section', [], $this->editor->id);

    expect($answer['reply'])->toBe('Which category should it go under?')
        ->and($answer['result'])->toBeNull()
        ->and($answer['error'])->toBeNull();
});
