<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Filament\Pages\AuthorPerformance;
use Modules\Articles\Filament\Pages\EditorialCalendar;
use Modules\Articles\Filament\Resources\Articles\Pages\EditArticle;
use Modules\Articles\Filament\Widgets\ArticleStatsWidget;
use Modules\Articles\Filament\Widgets\ContentQueueWidget;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Articles\Services\ContentOpsService;
use Modules\Authors\Services\AuthorService;
use Modules\Core\Enums\SiteNiche;

/** Phase 7: editorial calendar, content queue, per-article stats, author performance. */
beforeEach(function () {
    $this->admin = User::factory()->superAdmin()->create();
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business]);

    tenancy()->initialize($this->site);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setCurrentDomain('admin.mediaverse.localhost');
    $this->actingAs($this->admin);

    $articles = app(ArticleService::class);
    $categoryId = Category::where('slug', 'bitcoin')->value('id');
    $this->author = app(AuthorService::class)->create(['name' => 'Sarah Writer', 'is_active' => true]);

    $this->published = $articles->create(['title' => 'Live story', 'body' => '<p>x</p>', 'category_id' => $categoryId, 'author_id' => $this->author->id, 'status' => ArticleStatus::Published, 'published_at' => now()->subHour()]);
    $this->scheduled = $articles->create(['title' => 'Tomorrow story', 'body' => '<p>x</p>', 'category_id' => $categoryId, 'status' => ArticleStatus::Scheduled, 'published_at' => now()->addDay()->setTime(9, 30)]);
    $this->draft = $articles->create(['title' => 'Unfinished story', 'body' => '<p>x</p>', 'category_id' => $categoryId, 'status' => ArticleStatus::Draft]);
});

it('builds the calendar month with scheduled and published articles on their days', function () {
    $calendar = app(ContentOpsService::class)->calendar(CarbonImmutable::today());
    $days = collect($calendar['weeks'])->flatten(1);

    expect($days->count() % 7)->toBe(0)
        ->and($days->firstWhere('isToday', true)['published']->pluck('title')->all())->toContain('Live story');

    $tomorrow = $days->first(fn (array $day) => $day['date']->isSameDay(now()->addDay()));

    if ($tomorrow !== null) { // tomorrow may be in the next month's grid
        expect($tomorrow['scheduled']->pluck('title')->all())->toBe(['Tomorrow story']);
    }

    expect($days->flatMap(fn (array $day) => $day['published']->merge($day['scheduled']))->pluck('title'))->not->toContain('Unfinished story');
});

it('renders the editorial calendar and moves between months', function () {
    Livewire::test(EditorialCalendar::class)
        ->assertOk()
        ->assertSee('Live story')
        ->call('nextMonth')
        ->assertSet('month', now()->addMonthNoOverflow()->format('Y-m'));
});

it('shows drafts, scheduled and recent articles in the content queue', function () {
    Livewire::test(ContentQueueWidget::class)
        ->assertOk()
        ->assertSee('Unfinished story')
        ->assertSee('Tomorrow story')
        ->assertSee('Live story');
});

it('shows article stats on the edit page', function () {
    Livewire::test(ArticleStatsWidget::class, ['record' => $this->published])
        ->assertOk()
        ->assertSee('Total views')
        ->assertSee('Views, last 30 days');

    Livewire::test(EditArticle::class, ['record' => $this->published->getRouteKey()])->assertOk();
});

it('lists authors with their published articles in the period', function () {
    Livewire::test(AuthorPerformance::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$this->author])
        ->assertSee('Sarah Writer');
});
