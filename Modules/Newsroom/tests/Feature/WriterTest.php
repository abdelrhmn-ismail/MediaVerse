<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Category;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Ai\AiClient;
use Modules\Newsroom\Ai\AiClientFactory;
use Modules\Newsroom\Ai\AiReply;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Services\NewsroomService;
use Modules\Newsroom\Services\PageReader;
use Modules\Newsroom\Services\WriterService;
use Modules\Newsroom\Support\HtmlCleaner;

/** Phase 15 step 2: one article from a topic (research → write → check → draft). No real AI or web calls. */

/** Every AI call answers with the next item of $answers, whatever the model. */
function fakeWriterAi(array $answers): void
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
                    return new AiReply((string) array_shift($this->factory->answers), 500, 500, 'stop');
                }
            };
        }
    });
}

function articleBody(int $words): string
{
    return '<h2>Key points</h2><ul><li>Rates held</li></ul><h2>What happened</h2><p>'.trim(str_repeat('word ', $words)).'</p>';
}

beforeEach(function () {
    config()->set('newsroom.order', ['groq']);
    config()->set('newsroom.providers.groq', ['label' => 'Groq', 'url' => 'x', 'key' => 'k', 'models' => ['big', 'small'], 'daily_requests' => 0, 'daily_tokens' => 0, 'free' => true]);

    // Every link is "public" in tests, and every page has article text.
    app()->instance(PageReader::class, new class extends PageReader
    {
        public function isPublicUrl(string $url): bool
        {
            return true;
        }
    });

    Http::fake([
        '*' => Http::response('<html><head><title>Fed holds rates</title></head><body><article>'
            .str_repeat('<p>The Federal Reserve held its benchmark rate at 4.25% on Wednesday, the central bank said in a statement.</p>', 5)
            .'</article></body></html>', 200, ['Content-Type' => 'text/html']),
    ]);
});

it('researches, writes, checks and saves a draft by the desk author', function () {
    $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance'])->run(function () {
        $category = Category::create(['name' => 'Economy', 'slug' => 'economy', 'is_active' => true]);

        fakeWriterAi([
            '{"summary": "The Fed held rates.", "facts": [{"text": "Rate held at 4.25%", "source": 1}], "angle": "mortgages", "keywords": ["fed rates"]}',
            json_encode(['title' => 'Fed holds rates at 4.25%', 'excerpt' => 'The Fed held.', 'body_html' => articleBody(650).'<script>x</script><h1 onclick="y">Big</h1>', 'meta_title' => 'Fed holds rates', 'meta_description' => 'The Fed held rates.', 'focus_keyword' => 'fed rates', 'tags' => ['Federal Reserve', 'Rates'], 'category_id' => $category->id]),
            '{"passed": true, "problems": []}',
        ]);

        $result = app(WriterService::class)->writeFromTopic('Fed rates', ArticleType::News, ['https://example.com/fed']);

        $article = $result['article'];

        expect($result['error'])->toBeNull()
            ->and($article->status)->toBe(ArticleStatus::Draft)
            ->and($article->title)->toBe('Fed holds rates at 4.25%')
            ->and($article->category_id)->toBe($category->id)
            ->and($article->author_id)->toBe(app(NewsroomService::class)->deskAuthor()->id)
            ->and($article->tags->pluck('name')->all())->toBe(['Federal Reserve', 'Rates'])
            ->and($article->body)->not->toContain('<script')->not->toContain('<h1')->not->toContain('onclick')
            ->and($article->body)->toContain('not financial advice')
            ->and($article->body)->toContain('<h2>Sources</h2>')
            ->and($article->body)->toContain('https://example.com/fed')
            ->and($result['problems'])->toBe([])
            ->and($result['story']->fresh()->status)->toBe(StoryStatus::Done);
    });
});

it('revises once when the check finds problems, and keeps what is still wrong', function () {
    $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance'])->run(function () {
        Category::create(['name' => 'Economy', 'slug' => 'economy', 'is_active' => true]);

        fakeWriterAi([
            '{"summary": "s", "facts": [{"text": "Rate held at 4.25%", "source": 1}]}',
            json_encode(['title' => 'Fed cuts rates', 'excerpt' => 'e', 'body_html' => articleBody(300), 'tags' => ['Fed']]),
            '{"passed": false, "problems": ["The Fed did not cut rates."]}',
            json_encode(['title' => 'Fed holds rates', 'excerpt' => 'e', 'body_html' => articleBody(700), 'tags' => []]),
            '{"passed": false, "problems": ["The date is not in the notes."]}',
        ]);

        $result = app(WriterService::class)->writeFromTopic('Fed rates', ArticleType::News, ['https://example.com/fed']);

        expect($result['article']->title)->toBe('Fed holds rates')
            ->and($result['article']->tags->pluck('name')->all())->toBe(['Fed'])
            ->and($result['problems'])->toBe(['The date is not in the notes.']);
    });
});

it('fails clearly when no source can be read', function () {
    Http::fake(['*' => Http::response('Forbidden', 403)]);

    $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance'])->run(function () {
        $result = app(WriterService::class)->writeFromTopic('Fed rates', ArticleType::News, ['https://example.com/fed']);

        expect($result['article'])->toBeNull()
            ->and($result['error'])->toContain('None of the links could be read')
            ->and($result['story']->fresh()->status)->toBe(StoryStatus::Failed);
    });
});

it('keeps only simple article HTML', function () {
    $html = HtmlCleaner::clean('<h1>T</h1><p style="x" onclick="y">Hi <b>there</b> <a href="javascript:alert(1)">bad</a> <a href="https://ok.com" class="c">ok</a></p><iframe src="x"></iframe><h4>Deep</h4>');

    expect($html)->toBe('<h2>T</h2><p>Hi <strong>there</strong> bad <a href="https://ok.com" rel="nofollow noopener" target="_blank">ok</a></p><h3>Deep</h3>');
});

it('never reads private or local addresses', function () {
    $reader = new PageReader;

    expect($reader->isPublicUrl('http://127.0.0.1/admin'))->toBeFalse()
        ->and($reader->isPublicUrl('http://192.168.1.10/'))->toBeFalse()
        ->and($reader->isPublicUrl('http://finance.mediaverse.localhost/'))->toBeFalse()
        ->and($reader->isPublicUrl('file:///etc/passwd'))->toBeFalse();
});
