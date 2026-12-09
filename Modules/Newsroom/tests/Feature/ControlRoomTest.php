<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Models\Correction;
use Modules\Articles\Services\ArticleService;
use Modules\Articles\Services\CorrectionService;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Services\ControlRoomService;
use Modules\Newsroom\Services\NewsroomService;
use Modules\Pages\Services\TrustPagesService;
use Modules\Seo\Models\Redirect;
use Modules\Seo\Services\ContentCleanupService;

/** Phase 17 step 10: control room, kill switch, content cleanup, corrections, trust pages. */

function controlRoomArticle(string $title, ?string $at = null): Article
{
    return app(ArticleService::class)->create([
        'title' => $title,
        'body' => '<p>Text.</p>',
        'status' => ArticleStatus::Published,
        'published_at' => $at ?? now()->subHour(),
        'category_id' => Category::query()->value('id'),
    ]);
}

beforeEach(function () {
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance']);
    tenancy()->initialize($this->site);
    Category::firstOrCreate(['slug' => 'markets'], ['name' => 'Markets', 'is_active' => true]);
});

it('pauses one site and every site', function () {
    $room = app(ControlRoomService::class);

    $room->setEnabled(true);
    expect($room->isEnabled())->toBeTrue()
        ->and(app(NewsroomService::class)->isEnabled())->toBeTrue();

    config(['newsroom.paused' => true]);
    expect($room->pausedEverywhere())->toBeTrue()
        ->and(app(NewsroomService::class)->isEnabled())->toBeFalse();

    config(['newsroom.paused' => false]);
    $room->setEnabled(false);
    expect(app(NewsroomService::class)->isEnabled())->toBeFalse();
});

it('counts the pipeline and compares AI and human articles', function () {
    $room = app(ControlRoomService::class);

    expect($room->pipeline())->toHaveKeys(['found', 'planned', 'writing', 'held', 'failed', 'review', 'published'])
        ->and($room->aiVsHuman())->toHaveKeys(['ai', 'human']);
});

it('merges an article into another with a 301', function () {
    $weak = controlRoomArticle('Bitcoin price today');
    $strong = controlRoomArticle('Bitcoin price record');
    $from = $weak->url();

    app(ContentCleanupService::class)->merge($weak, $strong);

    expect($weak->refresh()->status)->toBe(ArticleStatus::Archived)
        ->and(Redirect::query()->where('from_path', $from)->value('to_path'))->toBe($strong->url());

    expect(fn () => app(ContentCleanupService::class)->merge($strong, $strong))->toThrow(ValidationException::class);
});

it('lists old articles nobody reads and retires them to their category', function () {
    $old = controlRoomArticle('Old market note', now()->subDays(200)->toDateTimeString());
    controlRoomArticle('Fresh market note');

    $stale = app(ContentCleanupService::class)->stale();
    expect($stale->pluck('id')->all())->toBe([$old->id]);

    $from = $old->url();
    app(ContentCleanupService::class)->retire($old);

    expect(Redirect::query()->where('from_path', $from)->value('to_path'))->toBe($old->category->url());
});

it('adds a dated correction to the article and the public page', function () {
    $article = controlRoomArticle('Fed raises rates');

    app(CorrectionService::class)->add($article, 'An earlier version said 5%. It was 4.5%.');

    expect($article->refresh()->body)->toStartWith('<p><em><strong>Correction,')
        ->and(Correction::query()->count())->toBe(1)
        ->and(app(CorrectionService::class)->forPublicPage()->total())->toBe(1);

    expect(fn () => app(CorrectionService::class)->add($article, 'short'))->toThrow(ValidationException::class);

    $this->get('http://finance.mediaverse.localhost/corrections')
        ->assertOk()->assertSee('Fed raises rates');
});

it('creates the trust pages once, as drafts', function () {
    $service = app(TrustPagesService::class);

    expect($service->create())->toBe(2)
        ->and($service->create())->toBe(0);
});
