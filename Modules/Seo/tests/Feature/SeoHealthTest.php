<?php

declare(strict_types=1);

use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Filament\Resources\Articles\Pages\ListArticles;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;
use Modules\Seo\Filament\Pages\SeoHealth;
use Modules\Seo\Services\SeoService;
use Modules\Sites\Filament\Pages\SearchAllSites;

/** Phase 7: stored SEO scores, the SEO health report, search across sites, CSV export. */
beforeEach(function () {
    $this->admin = User::factory()->superAdmin()->create();
    $this->finance = $this->createSite('finance', ['niche' => SiteNiche::Business]);

    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function writeArticle(string $title, array $extra = []): Article
{
    return app(ArticleService::class)->create(array_merge([
        'title' => $title,
        'body' => '<p>Short body.</p>',
        'category_id' => Category::query()->value('id'),
        'status' => ArticleStatus::Published,
    ], $extra));
}

it('stores the SEO score on save and sums up the health of the site', function () {
    tenancy()->initialize($this->finance);

    $article = writeArticle('Gold hits a record', ['excerpt' => 'Gold rose again.', 'seo' => ['focus_keyword' => 'gold']]);
    writeArticle('Same title twice');
    writeArticle('Same title twice', ['featured_image' => 'sites/finance/x.jpg']);

    $seo = $article->fresh()->seo;
    expect($seo->seo_score)->toBeInt()->toBeGreaterThan(0)->toBeLessThanOrEqual(100)
        ->and($seo->seo_issues)->toBeArray()->not->toBeEmpty();

    $summary = app(SeoService::class)->healthSummary();

    expect($summary['articles'])->toBe(3)
        ->and($summary['average'])->toBeInt()
        ->and($summary['missing_keyword'])->toBe(2)
        ->and($summary['missing_description'])->toBe(2)
        ->and($summary['missing_alt'])->toBe(1)
        ->and($summary['duplicate_titles'])->toBe(2)
        ->and($summary['thin'])->toBe(3);

    expect(app(SeoService::class)->rescoreAll())->toBe(3);
});

it('shows the SEO health report and exports articles as CSV', function () {
    tenancy()->initialize($this->finance);
    $article = writeArticle('Oil slides again');

    $this->actingAs($this->admin);

    Livewire::test(SeoHealth::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$article])
        ->filterTable('issue', 'keyword')
        ->assertCanSeeTableRecords([$article]);

    Livewire::test(ListArticles::class)
        ->callAction('exportCsv')
        ->assertFileDownloaded('articles-finance-'.now()->format('Y-m-d').'.csv');
});

it('searches every site and switches to the right one on the way', function () {
    $gaming = $this->createSite('gaming', ['niche' => SiteNiche::Gaming]);

    $gaming->run(fn () => writeArticle('Zelda remake announced'));
    $this->finance->run(fn () => writeArticle('Gold hits a record'));

    $this->actingAs($this->admin);
    tenancy()->end();

    Livewire::test(SearchAllSites::class)
        ->set('q', 'zelda')
        ->assertSee('Zelda remake announced')
        ->assertSee('switch-site/gaming', false)
        ->assertDontSee('Gold hits a record');

    $this->get('http://admin.mediaverse.localhost/admin/switch-site/gaming?redirect=/admin/articles')
        ->assertRedirect('/admin/articles');

    // Never to another host.
    $this->get('http://admin.mediaverse.localhost/admin/switch-site/gaming?redirect=//evil.example/admin')
        ->assertRedirect('http://admin.mediaverse.localhost/admin');
});
