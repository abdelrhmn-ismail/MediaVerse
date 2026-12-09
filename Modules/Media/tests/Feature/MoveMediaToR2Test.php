<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Authors\Models\Author;
use Modules\Authors\Services\AuthorService;
use Modules\Core\Enums\SiteNiche;
use Modules\Media\Models\Media;
use Modules\Media\Services\MediaLibraryService;
use Modules\Media\Services\MediaMoveService;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 13: media:move-to-r2 copies the local files to R2 in the new layout and rewrites the stored paths. */
beforeEach(function () {
    Storage::fake('public');
    Storage::fake('r2');
    $this->travelTo(Carbon::parse('2026-12-07 10:00'));
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business]);

    // Files saved before phase 13, in the old sites/{id}/... layout on the local disk.
    $public = Storage::disk('public');
    $public->put('sites/finance/branding/finance-logo-aa11bb.png', UploadedFile::fake()->image('logo.png', 300, 100)->get());
    $public->put('sites/finance/articles/2026/11/gold-bars-bb22cc.webp', 'cover');
    $public->put('sites/finance/articles/content/2026/11/chart-cc33dd.webp', 'chart');
    $public->put('sites/finance/authors/jane-markets-dd44ee.webp', 'photo');
    $public->put('sites/finance/videos/trailer-ee55ff.mp4', 'video');

    $this->site->run(function () {
        app(SiteSettingsService::class)->save(['branding' => ['logo' => 'sites/finance/branding/finance-logo-aa11bb.png', 'tagline' => 'Markets']]);

        app(ArticleService::class)->create([
            'title' => 'Gold hits a record',
            'body' => '<p>Gold.</p><img src="/storage/sites/finance/articles/content/2026/11/chart-cc33dd.webp" data-id="sites/finance/articles/content/2026/11/chart-cc33dd.webp" alt="Chart">',
            'category_id' => Category::where('slug', 'gold')->value('id'),
            'status' => ArticleStatus::Draft,
            'featured_image' => 'sites/finance/articles/2026/11/gold-bars-bb22cc.webp',
            // A file that was never on the disk: reported, left as it is.
            'seo' => ['og_image' => 'sites/finance/seo/lost-ff66gg.webp'],
        ]);

        app(AuthorService::class)->create(['name' => 'Jane Markets', 'avatar' => 'sites/finance/authors/jane-markets-dd44ee.webp']);
        app(MediaLibraryService::class)->sync(); // library rows for the old files (media disk = public)
    });
});

it('shows what would move in a dry run and changes nothing', function () {
    $report = $this->site->run(fn () => app(MediaMoveService::class)->moveCurrentSite(dryRun: true));

    expect($report->dryRun)->toBeTrue()
        ->and($report->copied)->toBe(5)
        ->and($report->alreadyThere)->toBe(0)
        ->and($report->missing)->toBe(['sites/finance/seo/lost-ff66gg.webp'])
        ->and($report->updated)->toMatchArray(['settings' => 1, 'articles' => 1, 'authors' => 1, 'library' => 5])
        ->and(Storage::disk('r2')->allFiles())->toBe([]);

    $this->site->run(function () {
        expect(app(SiteSettingsService::class)->get('branding.logo'))->toBe('sites/finance/branding/finance-logo-aa11bb.png')
            ->and(Article::value('featured_image'))->toBe('sites/finance/articles/2026/11/gold-bars-bb22cc.webp');
    });

    // The command's dry run works while media stays on this server; a real run needs R2 switched on.
    $this->artisan('media:move-to-r2', ['--dry-run' => true])->expectsOutputToContain('Dry run')->assertSuccessful(); // a missing file is only reported
    $this->artisan('media:move-to-r2')->expectsOutputToContain('Save site media on R2')->assertFailed();
    expect(Storage::disk('r2')->allFiles())->toBe([]);
});

it('copies the files to R2 in the new layout and rewrites every stored path', function () {
    config(['media.disk' => 'r2']);

    $this->artisan('media:move-to-r2', ['--site' => 'finance'])->expectsOutputToContain('Finance')->assertSuccessful();

    $r2 = Storage::disk('r2');
    expect($r2->allFiles())->toEqualCanonicalizing([
        'finance/branding/finance-logo-aa11bb.png',
        'finance/articles/2026/11/gold-bars-bb22cc.webp',
        'finance/articles/2026/11/chart-cc33dd.webp',
        'finance/authors/jane-markets-dd44ee.webp',
        'finance/library/'.date('Y/m', Storage::disk('public')->lastModified('sites/finance/videos/trailer-ee55ff.mp4')).'/trailer-ee55ff.mp4',
    ])
        ->and($r2->get('finance/articles/2026/11/gold-bars-bb22cc.webp'))->toBe('cover')
        // Local files are kept until the owner removes them.
        ->and(Storage::disk('public')->exists('sites/finance/articles/2026/11/gold-bars-bb22cc.webp'))->toBeTrue();

    $this->site->run(function () use ($r2) {
        $article = Article::firstOrFail();

        expect(app(SiteSettingsService::class)->get('branding.logo'))->toBe('finance/branding/finance-logo-aa11bb.png')
            ->and(app(SiteSettingsService::class)->get('branding.tagline'))->toBe('Markets')
            ->and($article->featured_image)->toBe('finance/articles/2026/11/gold-bars-bb22cc.webp')
            ->and($article->body)->toContain('data-id="finance/articles/2026/11/chart-cc33dd.webp"')
            ->and($article->body)->toContain('src="'.$r2->url('finance/articles/2026/11/chart-cc33dd.webp').'"')
            ->and($article->body)->not->toContain('sites/finance')
            ->and(Author::value('avatar'))->toBe('finance/authors/jane-markets-dd44ee.webp')
            ->and($article->seo->og_image)->toBe('sites/finance/seo/lost-ff66gg.webp') // missing: untouched
            ->and(Media::where('path', 'like', 'sites/%')->count())->toBe(0)
            ->and(Media::where('path', 'finance/authors/jane-markets-dd44ee.webp')->value('disk'))->toBe('r2')
            ->and(Media::where('path', 'finance/articles/2026/11/chart-cc33dd.webp')->value('folder'))->toBe('articles/2026/11');
    });

    // Running it again copies and changes nothing.
    $again = $this->site->run(fn () => app(MediaMoveService::class)->moveCurrentSite(dryRun: false));

    expect($again->copied)->toBe(0)
        ->and($again->alreadyThere)->toBe(5)
        ->and($again->totalUpdated())->toBe(0)
        ->and($again->failed)->toBe([]);
});

it('maps old paths to the new layout', function () {
    $this->site->run(function () {
        $mover = app(MediaMoveService::class);
        $public = Storage::disk('public');

        expect($mover->newPath('sites/finance/articles/content/2026/11/chart-cc33dd.webp', $public))->toBe('finance/articles/2026/11/chart-cc33dd.webp')
            ->and($mover->newPath('sites/finance/branding/finance-logo-aa11bb.png', $public))->toBe('finance/branding/finance-logo-aa11bb.png')
            ->and($mover->newPath('sites/finance/demo/cover-ab12cd.webp', $public))->toBe('finance/articles/2026/12/cover-ab12cd.webp')
            ->and($mover->newPath('finance/library/2026/10/clip-ab12cd.mp4', $public))->toBe('finance/library/2026/10/clip-ab12cd.mp4');
    });
});
