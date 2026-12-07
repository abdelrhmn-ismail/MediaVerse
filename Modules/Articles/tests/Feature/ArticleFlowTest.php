<?php

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Filament\Resources\Articles\Pages\CreateArticle;
use Modules\Articles\Filament\Resources\Articles\Pages\EditArticle;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Articles\Services\CategoryService;
use Modules\Authors\Services\AuthorService;
use Modules\Core\Enums\SiteNiche;

beforeEach(function () {
    $this->admin = User::factory()->superAdmin()->create();
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business]);
});

it('gives a new finance site its default categories', function () {
    $this->openSiteDashboard($this->site);

    expect(Category::whereNull('parent_id')->pluck('name')->all())->toContain('Markets', 'Crypto', 'Gold & Metals')
        ->and(Category::where('slug', 'bitcoin')->first()->parent->name)->toBe('Crypto');
});

it('opens the content screens in the site\'s own dashboard only', function () {
    $this->actingAs($this->admin);

    // Site screens are not part of the platform admin.
    $this->get('http://admin.mediaverse.localhost/admin/articles')->assertNotFound();

    $this->get('http://admin.mediaverse.localhost/admin/site/finance')->assertOk()->assertSee('Finance')->assertSee('All sites');

    foreach (['articles', 'articles/create', 'categories', 'categories/create', 'tags', 'authors', 'authors/create', 'site-settings', 'seo-settings', 'seo-health'] as $page) {
        $this->get("http://admin.mediaverse.localhost/admin/site/finance/{$page}")->assertOk();
    }

    $this->get('http://admin.mediaverse.localhost/admin/site/unknown/articles')->assertNotFound();
});

it('writes and publishes an article with tags and SEO from the admin', function () {
    $this->actingAs($this->admin);
    $this->openSiteDashboard($this->site);

    $bitcoin = Category::where('slug', 'bitcoin')->first();
    $author = app(AuthorService::class)->create(['name' => 'Jane Markets', 'job_title' => 'Crypto Editor']);

    $component = Livewire::test(CreateArticle::class)
        ->fillForm([
            'title' => 'Bitcoin tops $100,000 for the first time',
            'excerpt' => 'Bitcoin hit a record high as ETF inflows surged.',
            'body' => '<p>Bitcoin price rallied today.</p><h2>Why bitcoin price is rising</h2><p>'.str_repeat('Markets moved higher on strong demand. ', 60).'</p>',
            'category_id' => $bitcoin->id,
            'author_id' => $author->id,
            'status' => ArticleStatus::Published->value,
            'is_breaking' => true,
            'seo' => [
                'focus_keyword' => 'bitcoin price',
                'meta_title' => 'Bitcoin price tops $100K: what is driving the rally',
                'schema_type' => 'NewsArticle',
                'news_keywords' => ['Bitcoin', 'Crypto'],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $article = Article::with('seo', 'category.parent')->firstOrFail();

    expect($article->slug)->toBe('bitcoin-tops-100000-for-the-first-time')
        ->and($article->status)->toBe(ArticleStatus::Published)
        ->and($article->published_at)->not->toBeNull()
        ->and($article->reading_time)->toBeGreaterThan(0)
        ->and($article->created_by)->toBe($this->admin->id)
        ->and($article->path())->toBe('crypto/bitcoin/bitcoin-tops-100000-for-the-first-time')
        ->and($article->seo->focus_keyword)->toBe('bitcoin price')
        ->and($article->seo->news_keywords)->toBe(['Bitcoin', 'Crypto']);

    Livewire::test(EditArticle::class, ['record' => $article->getKey()])
        ->assertSchemaStateSet(['seo.focus_keyword' => 'bitcoin price'])
        ->fillForm(['subtitle' => 'ETF inflows hit a record'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($article->fresh()->subtitle)->toBe('ETF inflows hit a record');
});

it('schedules articles and publishes them when due', function () {
    $this->openSiteDashboard($this->site);
    $service = app(ArticleService::class);
    $category = Category::where('slug', 'gold')->first();

    $article = $service->create([
        'title' => 'Gold outlook',
        'body' => '<p>Gold.</p>',
        'category_id' => $category->id,
        'status' => ArticleStatus::Published,
        'published_at' => now()->addHour(),
    ]);

    expect($article->status)->toBe(ArticleStatus::Scheduled)
        ->and(fn () => $service->create(['title' => 'Past', 'body' => 'x', 'category_id' => $category->id, 'status' => ArticleStatus::Scheduled, 'published_at' => now()->subHour()]))
        ->toThrow(ValidationException::class);

    $this->travel(2)->hours();

    expect($service->publishDueScheduled())->toBe(1)
        ->and($article->fresh()->status)->toBe(ArticleStatus::Published);
});

it('keeps categories to two levels and protects used ones', function () {
    $this->openSiteDashboard($this->site);
    $service = app(CategoryService::class);
    $crypto = Category::where('slug', 'crypto')->first();
    $bitcoin = Category::where('slug', 'bitcoin')->first();

    expect(fn () => $service->create(['name' => 'Bitcoin ETFs', 'parent_id' => $bitcoin->id]))->toThrow(ValidationException::class)
        ->and(fn () => $service->update($crypto, ['parent_id' => Category::where('slug', 'markets')->value('id')]))->toThrow(ValidationException::class)
        ->and($service->canDelete($crypto))->toBeFalse()
        ->and($service->create(['name' => 'Crypto'])->slug)->toBe('crypto-2');
});

it('keeps each site content in its own database', function () {
    $gaming = $this->createSite('gaming', ['niche' => SiteNiche::Gaming]);

    $this->openSiteDashboard($this->site);
    app(ArticleService::class)->create(['title' => 'Finance only', 'body' => 'x', 'category_id' => Category::first()->id]);

    $this->openSiteDashboard($gaming);
    expect(Article::count())->toBe(0)
        ->and(Category::where('slug', 'crypto')->exists())->toBeFalse()
        ->and(Category::where('slug', 'playstation')->exists())->toBeTrue();
});
