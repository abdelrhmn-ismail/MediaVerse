<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Ai\AiClient;
use Modules\Newsroom\Ai\AiClientFactory;
use Modules\Newsroom\Ai\AiReply;
use Modules\Newsroom\Enums\SeoFixStatus;
use Modules\Newsroom\Models\SeoFix;
use Modules\Newsroom\Services\SeoFixService;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 19 step 7: the automatic SEO fixer. Fake AI; no outside calls. */

function seoFixAi(array $answer): void
{
    app()->instance(AiClientFactory::class, new class($answer) extends AiClientFactory
    {
        public function __construct(public array $answer)
        {
        }

        public function make(string $provider, array $config): AiClient
        {
            $answer = $this->answer;

            return new class($answer) implements AiClient
            {
                public function __construct(public array $answer)
                {
                }

                public function chat(string $model, array $messages, int $maxTokens, bool $json): AiReply
                {
                    return new AiReply((string) json_encode($this->answer), 100, 100, 'stop');
                }
            };
        }
    });
}

function seoFixArticle(array $extra = []): Article
{
    return app(ArticleService::class)->create($extra + [
        'title' => 'Gold rises',
        'excerpt' => '',
        'body' => '<p>Gold prices rose on Monday as the dollar slipped. Gold traders expect more gains this week.</p><p><img src="/media/finance/articles/gold-bars.jpg"></p>',
        'status' => ArticleStatus::Published,
        'published_at' => now()->subDays(10),
        'category_id' => Category::query()->value('id'),
    ]);
}

/** A good answer for every field the fixer may ask for. */
function seoFixAnswer(array $override = []): array
{
    return $override + [
        'meta_title' => 'Gold prices rise as the dollar slips on Monday',
        'meta_description' => 'Gold prices rose on Monday as the US dollar slipped, and traders now expect more gains for the metal this week. Here is what moved the market.',
        'focus_keyword' => 'Gold prices',
        'excerpt' => 'Gold prices rose on Monday as the dollar slipped, and traders expect more gains this week.',
        'featured_image_alt' => null,
        'body_image_alts' => ['Stacked gold bars in a vault'],
    ];
}

beforeEach(function () {
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance']);
    tenancy()->initialize($this->site);
    Category::firstOrCreate(['slug' => 'markets'], ['name' => 'Markets', 'is_active' => true]);

    config()->set('newsroom.order', ['groq']);
    config()->set('newsroom.providers.groq', ['label' => 'Groq', 'url' => 'x', 'key' => 'k', 'models' => ['big'], 'daily_requests' => 0, 'daily_tokens' => 0, 'free' => true]);
    app(SiteSettingsService::class)->save(['newsroom' => ['enabled' => true, 'mode' => 'review', 'seo_fix' => ['enabled' => true, 'per_day' => 5]]]);
    Http::preventStrayRequests();
});

it('finds the problems the fixer knows', function () {
    $problems = app(SeoFixService::class)->problems(seoFixArticle());

    expect($problems)->toContain('meta_title', 'meta_description', 'focus_keyword', 'excerpt', 'image_alt', 'links_out', 'orphan');
});

it('writes a fix that waits, then applies it without changing the URL, title or updated date', function () {
    seoFixAi(seoFixAnswer());
    $article = seoFixArticle();
    $url = $article->url();
    $updated = $article->fresh()->updated_at;

    $fix = app(SeoFixService::class)->fix($article, adminUserId: 1);

    expect($fix->status)->toBe(SeoFixStatus::Pending)
        ->and(array_keys($fix->changes))->toContain('meta_title', 'meta_description', 'focus_keyword', 'excerpt', 'body_alts')
        ->and($fix->changes['focus_keyword']['after'])->toBe('gold prices')
        ->and(fn () => app(SeoFixService::class)->fix($article->fresh(), 1))->toThrow(ValidationException::class);

    $this->travel(1)->minutes();
    $after = app(SeoFixService::class)->apply($fix);

    expect($after->title)->toBe('Gold rises')
        ->and($after->url())->toBe($url)
        ->and($after->updated_at->equalTo($updated))->toBeTrue()
        ->and($after->excerpt)->toStartWith('Gold prices rose on Monday')
        ->and((string) $after->body)->toContain('alt="Stacked gold bars in a vault"')
        ->and($after->seo->meta_title)->toBe('Gold prices rise as the dollar slips on Monday')
        ->and($after->seo->focus_keyword)->toBe('gold prices')
        ->and($fix->fresh()->status)->toBe(SeoFixStatus::Applied)
        ->and(app(SeoFixService::class)->problems($after))->not->toContain('meta_title', 'meta_description', 'focus_keyword', 'excerpt', 'image_alt');
});

it('leaves out fields that do not pass the SEO check, and a keyword that is not in the article', function () {
    seoFixAi(seoFixAnswer(['meta_title' => 'Gold', 'focus_keyword' => 'silver futures', 'body_image_alts' => ['x']]));

    $fix = app(SeoFixService::class)->fix(seoFixArticle(), 1);

    expect($fix->changes)->not->toHaveKeys(['meta_title', 'focus_keyword', 'body_alts'])
        ->and($fix->changes)->toHaveKeys(['meta_description', 'excerpt'])
        ->and($fix->skipped)->toHaveCount(3);
});

it('refuses a fix when the article was edited after it was written', function () {
    seoFixAi(seoFixAnswer());
    $article = seoFixArticle();
    $fix = app(SeoFixService::class)->fix($article, 1);

    $this->travel(1)->minutes();
    app(ArticleService::class)->update($article->fresh(), ['title' => 'Gold rises again', 'slug' => $article->slug]);

    expect(fn () => app(SeoFixService::class)->apply($fix->fresh()))->toThrow(ValidationException::class);
});

it('applies automatic fixes on their own in the confident mode only when every problem got a fix', function () {
    app(SiteSettingsService::class)->save(['newsroom' => ['enabled' => true, 'mode' => 'confidence', 'seo_fix' => ['enabled' => true, 'per_day' => 5]]]);
    seoFixAi(seoFixAnswer());
    $good = seoFixArticle(['title' => 'Gold rises on Monday']);

    $r = app(SeoFixService::class)->run();

    expect($r['written'])->toBe(1)
        ->and($r['applied'])->toBe(1)
        ->and(SeoFix::query()->where('article_id', $good->id)->sole()->status)->toBe(SeoFixStatus::Applied)
        // Picked once in 30 days.
        ->and(app(SeoFixService::class)->run()['written'])->toBe(0);

    seoFixAi(seoFixAnswer(['meta_title' => 'Too short']));
    $weak = seoFixArticle(['title' => 'Silver falls', 'body' => '<p>Gold and silver prices fell on Tuesday.</p>']);
    app(SeoFixService::class)->run();

    expect(SeoFix::query()->where('article_id', $weak->id)->sole()->status)->toBe(SeoFixStatus::Pending);
});

it('adds alt text only to the pictures that have none', function () {
    $html = '<p><img src="/a.jpg" alt="Already"><img src="/b.jpg"><img alt="" src="/c.jpg"></p>';

    expect(SeoFixService::imagesWithoutAlt($html))->toBe(['/b.jpg', '/c.jpg'])
        ->and(SeoFixService::addAlts($html, ['Bee', 'Sea']))->toBe('<p><img src="/a.jpg" alt="Already"><img alt="Bee" src="/b.jpg"><img alt="Sea" src="/c.jpg"></p>');
});
