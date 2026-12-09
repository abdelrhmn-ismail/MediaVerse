<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Ai\AiClient;
use Modules\Newsroom\Ai\AiClientFactory;
use Modules\Newsroom\Ai\AiReply;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Services\ConfidenceService;
use Modules\Newsroom\Services\DeskService;
use Modules\Newsroom\Services\PageReader;
use Modules\Newsroom\Services\ReviewService;
use Modules\Newsroom\Services\TelegramService;
use Modules\Newsroom\Support\HtmlCleaner;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 17 step 4: auto-publish by confidence, the review queue, the Telegram bot. No real AI, web or Telegram calls. */

function fakeReviewAi(array $answers): void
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

                    return new AiReply((string) array_shift($this->factory->answers), 500, 500, 'stop');
                }
            };
        }
    });
}

/** Notes, article, fact check of an article that passes the gate. */
function cleanArticleAnswers(): array
{
    $paragraphs = ['<p>Fed rates were held this week.</p>'];

    for ($count = 6; $count < 700; $count += 70) {
        $paragraphs[] = '<p>'.trim(str_repeat('The bank kept its policy steady again. ', 10)).'</p>';
    }

    return [
        '{"summary": "The Fed held rates.", "facts": [{"text": "Rate held at 4.25%", "source": 1}], "keywords": ["fed rates"]}',
        json_encode(['title' => 'Fed rates held at 4.25%', 'slug' => 'fed-rates-held', 'excerpt' => 'The Fed held.', 'body_html' => '<h2>Key points</h2><ul><li>Rates held</li></ul>'.implode('', $paragraphs), 'meta_title' => 'Fed rates held', 'meta_description' => 'Fed rates were held at 4.25% this week.', 'focus_keyword' => 'fed rates', 'tags' => ['Fed']]),
        '{"passed": true, "problems": []}',
    ];
}

/** A story planned for now, reported by these sites. */
function storyFrom(array $sites, string $title = 'Fed holds rates'): Story
{
    return Story::create([
        'fingerprint' => md5($title.implode(',', $sites)),
        'title' => $title,
        'status' => StoryStatus::Planned,
        'type' => ArticleType::News,
        'plan_date' => CarbonImmutable::today()->toDateString(),
        'publish_at' => CarbonImmutable::now()->addMinutes(30)->startOfMinute(),
        'category_id' => Category::query()->value('id'),
        'keywords' => ['fed rates'],
        'signals' => array_map(fn (string $site): array => ['title' => "{$title} ({$site})", 'url' => "https://{$site}/fed-".md5($site), 'site' => $site, 'time' => now()->subHour()->toIso8601String()], $sites),
        'found_at' => now(),
        'last_seen_at' => now(),
    ]);
}

/** $count earlier articles of the category and type that went through review with this outcome. */
function reviewHistory(int $count, string $outcome): void
{
    for ($i = 0; $i < $count; $i++) {
        Story::create([
            'fingerprint' => "history-{$outcome}-{$i}", 'title' => "Old {$i}", 'status' => StoryStatus::Done,
            'type' => ArticleType::News, 'category_id' => Category::query()->value('id'),
            'review_outcome' => $outcome, 'reviewed_at' => now()->subDays(10 - $i),
        ]);
    }
}

function pendingArticle(string $title = 'Gold hits a record'): Article
{
    return app(ArticleService::class)->create([
        'title' => $title,
        'body' => "<p>Gold rose.</p>\n<h2>Why it matters</h2>\n<p>Rates.</p>\n<h2>Sources</h2>\n<ul><li><a href=\"https://a.test\">A</a></li></ul>",
        'status' => ArticleStatus::Pending,
        'category_id' => Category::query()->value('id'),
    ]);
}

function storyFor(Article $article): Story
{
    return Story::create([
        'fingerprint' => 'story-'.$article->id, 'title' => $article->title, 'status' => StoryStatus::Done,
        'type' => ArticleType::News, 'category_id' => $article->category_id, 'article_id' => $article->id,
        'written_hash' => ReviewService::hash($article),
    ]);
}

beforeEach(function () {
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance']);
    tenancy()->initialize($this->site);

    config()->set('newsroom.unsplash.access_key', null);
    config()->set('newsroom.telegram.token', null);
    config()->set('newsroom.order', ['groq']);
    config()->set('newsroom.providers.groq', ['label' => 'Groq', 'url' => 'x', 'key' => 'k', 'models' => ['big'], 'daily_requests' => 0, 'daily_tokens' => 0, 'free' => true]);

    app()->instance(PageReader::class, new class extends PageReader
    {
        public function isPublicUrl(string $url): bool
        {
            return true;
        }
    });

    Category::firstOrCreate(['slug' => 'economy'], ['name' => 'Economy', 'is_active' => true]);
});

function fakeSourcePages(): void
{
    Http::fake(['*' => Http::response('<html><head><title>Fed holds rates</title></head><body><article>'
        .str_repeat('<p>The Federal Reserve held its benchmark rate at 4.25% on Wednesday, the central bank said in a statement.</p>', 5)
        .'</article></body></html>', 200, ['Content-Type' => 'text/html'])]);
}

it('sends an article for review with the reasons while its category has not earned trust', function () {
    app(SiteSettingsService::class)->save(['newsroom' => ['mode' => 'confidence']]);
    fakeSourcePages();
    $story = storyFrom(['reuters.com', 'www.cnbc.com', 'apnews.com']);
    fakeReviewAi(cleanArticleAnswers());

    app(DeskService::class)->writeDue(5);
    $story->refresh();

    expect($story->article->status)->toBe(ArticleStatus::Pending)
        ->and($story->confidence)->toBe(75)
        ->and($story->review_reasons)->toHaveCount(1)
        ->and($story->review_reasons[0])->toContain('not earned trust yet (0 of 5')
        ->and($story->written_hash)->toBe(ReviewService::hash($story->article))
        ->and($story->review_outcome)->toBeNull();
});

it('publishes on its own when every check passes and the category is trusted', function () {
    app(SiteSettingsService::class)->save(['newsroom' => ['mode' => 'confidence', 'trust_after' => 5]]);
    reviewHistory(5, 'approved');
    fakeSourcePages();
    $story = storyFrom(['reuters.com', 'cnbc.com', 'apnews.com']);
    fakeReviewAi(cleanArticleAnswers());

    app(DeskService::class)->writeDue(5);
    $story->refresh();

    expect($story->article->status)->toBe(ArticleStatus::Scheduled)
        ->and($story->confidence)->toBe(100)
        ->and($story->review_reasons)->toBe([])
        ->and($story->review_outcome)->toBe('auto');
});

it('loses trust after a rejection, and never publishes sensitive topics or thinly sourced stories alone', function () {
    reviewHistory(6, 'approved');
    $confidence = app(ConfidenceService::class);
    $categoryId = Category::query()->value('id');
    $clean = ['blocking' => [], 'warnings' => []];
    $three = [['url' => 'https://www.reuters.com/a'], ['url' => 'https://m.cnbc.com/b'], ['url' => 'https://apnews.com/c']];

    expect($confidence->assess($clean, $three, $categoryId, ArticleType::News, 'Fed holds rates', [])['publish'])->toBeTrue()
        ->and($confidence->assess($clean, $three, $categoryId, ArticleType::News, 'Bank charged with fraud', [])['reasons'])->toBe(['Sensitive topic: fraud.'])
        ->and($confidence->assess($clean, $three, $categoryId, ArticleType::News, 'Fund wins an award', [])['publish'])->toBeTrue()
        ->and($confidence->assess($clean, [$three[0], ['url' => 'https://reuters.com/z']], $categoryId, ArticleType::News, 'Fed holds rates', [])['reasons'][0])->toBe('Only 1 independent source (3 needed).')
        ->and($confidence->assess(['blocking' => [], 'warnings' => ['Too long sentences.']], $three, $categoryId, ArticleType::News, 'Fed holds rates', [])['score'])->toBe(75)
        ->and($confidence->trust($categoryId, ArticleType::Analysis)['trusted'])->toBeFalse();

    reviewHistory(1, 'rejected');

    expect($confidence->trust($categoryId, ArticleType::News))->toMatchArray(['trusted' => false, 'rejected' => 1]);
});

it('remembers approvals, edits and rejections from the queue and from elsewhere', function () {
    $review = app(ReviewService::class);

    $clean = pendingArticle('Gold hits a record');
    $cleanStory = storyFor($clean);
    $edited = pendingArticle('Oil falls');
    $editedStory = storyFor($edited);
    $rejected = pendingArticle('Silver slips');
    $rejectedStory = storyFor($rejected);
    $elsewhere = pendingArticle('Copper climbs');
    $elsewhereStory = storyFor($elsewhere);

    $review->approve($clean);
    app(ArticleService::class)->update($edited, ['body' => $edited->body.'<p>An editor added this.</p>']);
    $review->approve($edited->fresh());
    $review->reject($rejected, 'Wrong numbers');
    app(ArticleService::class)->publish($elsewhere);

    expect($review->recordOutcomes())->toBe(1)
        ->and($clean->fresh()->status)->toBe(ArticleStatus::Published)
        ->and($cleanStory->fresh()->review_outcome)->toBe('approved')
        ->and($editedStory->fresh()->review_outcome)->toBe('edited')
        ->and($rejected->fresh()->status)->toBe(ArticleStatus::Draft)
        ->and($rejectedStory->fresh()->review_outcome)->toBe('rejected')
        ->and($rejectedStory->fresh()->notes['rejected_because'])->toBe('Wrong numbers')
        ->and($elsewhereStory->fresh()->review_outcome)->toBe('approved');

    expect(fn () => $review->approve($clean->fresh()))->toThrow(\Illuminate\Validation\ValidationException::class);
});

it('offers other headlines and rewrites one section from the notes', function () {
    $article = pendingArticle();
    storyFor($article);
    $review = app(ReviewService::class);

    expect($review->sections($article))->toBe([0 => null, 1 => 'Why it matters']);

    fakeReviewAi([
        '{"headlines": ["Gold hits a record as rates fall", "Gold climbs to an all-time high", "", "Gold record: what it means", "Gold tops $3,000", "One too many"]}',
        '{"html": "<h2>Ignored</h2><p>Lower rates make gold more attractive (source 1).</p>"}',
    ]);

    expect($review->headlines($article))->toBe(['Gold hits a record as rates fall', 'Gold climbs to an all-time high', 'Gold record: what it means', 'Gold tops $3,000', 'One too many']);

    $article = $review->rewriteSection($article, 1, 'Explain why rates matter.');

    expect($article->body)->toContain("<h2>Why it matters</h2>\n<p>Lower rates make gold more attractive.</p>")
        ->and($article->body)->toContain('<p>Gold rose.</p>')
        ->and($article->body)->toContain('<h2>Sources</h2>')
        ->and($article->body)->not->toContain('Ignored');
});

it('approves and rejects from Telegram buttons, only from the owner\'s chat', function () {
    config()->set('newsroom.telegram.token', 'TOKEN');
    config()->set('newsroom.telegram.chat_id', '555');
    $approve = pendingArticle('Gold hits a record');
    $reject = pendingArticle('Oil falls');
    $stranger = pendingArticle('Silver slips');
    $sent = [];

    Http::fake(function (Request $request) use ($approve, $reject, $stranger, &$sent) {
        $method = basename($request->url());
        $sent[] = [$method, $request->data()];

        return Http::response(['ok' => true, 'result' => $method !== 'getUpdates' ? true : [
            ['update_id' => 10, 'callback_query' => ['id' => 'q1', 'data' => "a:finance:{$approve->id}", 'message' => ['message_id' => 1, 'text' => 'Waiting', 'chat' => ['id' => 555]]]],
            ['update_id' => 11, 'callback_query' => ['id' => 'q2', 'data' => "r:finance:{$reject->id}", 'message' => ['message_id' => 2, 'text' => 'Waiting', 'chat' => ['id' => 555]]]],
            ['update_id' => 12, 'callback_query' => ['id' => 'q3', 'data' => "a:finance:{$stranger->id}", 'message' => ['message_id' => 3, 'text' => 'Waiting', 'chat' => ['id' => 999]]]],
        ]]);
    });

    expect(app(TelegramService::class)->poll())->toBe(2)
        ->and($approve->fresh()->status)->toBe(ArticleStatus::Published)
        ->and($reject->fresh()->status)->toBe(ArticleStatus::Draft)
        ->and($stranger->fresh()->status)->toBe(ArticleStatus::Pending)
        ->and(collect($sent)->where(0, 'answerCallbackQuery')->pluck('1.text')->all())->toBe(['✅ Approved and published', '❌ Rejected (back to drafts)'])
        ->and(cache('telegram-offset'))->toBe(13);
});

it('sends review requests with buttons and each problem once', function () {
    config()->set('newsroom.telegram.token', 'TOKEN');
    config()->set('newsroom.telegram.chat_id', '555');
    config()->set('newsroom.telegram.alerts', ['review', 'problems']);
    $sent = [];
    Http::fake(function (Request $request) use (&$sent) {
        $sent[] = $request->data();

        return Http::response(['ok' => true, 'result' => ['message_id' => 7]]);
    });
    $telegram = app(TelegramService::class);
    $article = pendingArticle();

    $telegram->reviewRequest($article, ['Only 2 independent sources (3 needed).']);
    $telegram->breaking($article);
    $telegram->problem('ai', 'No AI model can write right now.');
    $telegram->problem('ai', 'No AI model can write right now.');

    expect($sent)->toHaveCount(2)
        ->and($sent[0]['text'])->toContain('Gold hits a record')->toContain('Only 2 independent sources')
        ->and(collect($sent[0]['reply_markup']['inline_keyboard'])->flatten(1)->pluck('callback_data')->filter()->values()->all())->toBe(["a:finance:{$article->id}", "r:finance:{$article->id}"]);
});

it('removes the writer\'s note markers from the text', function () {
    expect(HtmlCleaner::clean('<p>Revenue rose 38% (source 2). Losses fell (sources 1 and 2), see [1, 3].</p>'))
        ->toBe('<p>Revenue rose 38%. Losses fell, see.</p>');
});
