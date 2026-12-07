<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Filament\Resources\Articles\Pages\ListArticles;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Articles\Services\ContentOpsService;
use Modules\Core\Enums\SiteNiche;

/** Phase 11: writers submit articles for review, editors publish them. */
beforeEach(function () {
    $this->writer = User::factory()->writer()->create();
    $this->editor = User::factory()->create();
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business]);
    $this->openSiteDashboard($this->site);

    $this->articles = app(ArticleService::class);
    $this->category = Category::where('slug', 'bitcoin')->value('id');
    $this->write = fn (array $extra = []) => $this->articles->create(array_merge([
        'title' => 'Writer story', 'body' => '<p>x</p>', 'category_id' => $this->category,
    ], $extra), $this->writer->id);
});

it('lets a writer save drafts and submit them, but never publish', function () {
    $draft = ($this->write)();
    expect($draft->status)->toBe(ArticleStatus::Draft);

    $pending = $this->articles->submitForReview($draft, $this->writer->id);
    expect($pending->status)->toBe(ArticleStatus::Pending)
        ->and(ArticleStatus::Pending->getLabel())->toBe('Pending review');

    expect(fn () => ($this->write)(['status' => ArticleStatus::Published]))->toThrow(ValidationException::class)
        ->and(fn () => $this->articles->publish($pending, $this->writer->id))->toThrow(ValidationException::class)
        ->and(fn () => ($this->write)(['status' => ArticleStatus::Scheduled, 'published_at' => now()->addDay()]))->toThrow(ValidationException::class);
});

it('lets an editor approve a pending article and locks it for the writer', function () {
    $pending = $this->articles->submitForReview(($this->write)(), $this->writer->id);

    expect(app(ContentOpsService::class)->queues()['pending']->pluck('id')->all())->toBe([$pending->id]);

    $live = $this->articles->publish($pending, $this->editor->id);
    expect($live->status)->toBe(ArticleStatus::Published)
        ->and($this->articles->canEdit($live, $this->writer->id))->toBeFalse()
        ->and($this->articles->canEdit($live, $this->editor->id))->toBeTrue()
        ->and(fn () => $this->articles->update($live, ['title' => 'Changed'], $this->writer->id))->toThrow(ValidationException::class);
});

it('keeps writers away from other writers\' articles', function () {
    $other = User::factory()->writer()->create();
    $article = ($this->write)();

    expect($this->articles->canEdit($article, $other->id))->toBeFalse()
        ->and(fn () => $this->articles->update($article, ['title' => 'Mine now'], $other->id))->toThrow(ValidationException::class);
});

it('shows writers only the screens they need', function () {
    $this->actingAs($this->writer);

    $this->get('/admin/site/finance/articles')->assertOk();
    $this->get('/admin/site/finance/articles/create')->assertOk();
    tenancy()->end();
    $this->get('/admin/site/finance/categories')->assertForbidden();
    tenancy()->end();
    $this->get('/admin/site/finance/site-settings')->assertForbidden();
    tenancy()->end();
    $this->get('/admin/sites')->assertForbidden();
    tenancy()->end();

    $this->openSiteDashboard($this->site);
    $pending = $this->articles->submitForReview(($this->write)(), $this->writer->id);

    // The editor sees "Approve & publish" on a pending article; the writer does not.
    $this->actingAs($this->editor);
    Livewire::test(ListArticles::class)->assertTableActionVisible('publish', $pending);

    $this->actingAs($this->writer);
    Livewire::test(ListArticles::class)->assertTableActionHidden('publish', $pending);
});
