<?php

declare(strict_types=1);

use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Filament\Resources\Articles\Pages\CreateArticle;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Authors\Services\AuthorService;
use Modules\Core\Enums\MediaFolder;
use Modules\Core\Enums\SiteNiche;
use Modules\Core\Support\SiteMedia;
use Modules\Media\Filament\LibraryPicker;
use Modules\Media\Filament\Resources\Media\Pages\EditMedia;
use Modules\Media\Filament\Resources\Media\Pages\ListMedia;
use Modules\Media\Models\Media;
use Modules\Media\Services\MediaLibraryService;
use Modules\Media\Support\MediaUsage;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 11: each site's images in one place, with texts, "where used" and a picker. */
beforeEach(function () {
    Storage::fake(SiteMedia::diskName());
    $this->withoutVite();
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business]);
});

it('adds every upload to the site library and removes deleted files', function () {
    $this->site->run(function () {
        $photo = SiteMedia::store(UploadedFile::fake()->image('IMG_1.jpg', 1600, 900), MediaFolder::Articles, 'Fed holds rates steady');
        $logo = SiteMedia::storeContents(UploadedFile::fake()->image('logo.png', 300, 100)->get(), 'branding', 'Finance logo', 'image/png', 'png');

        $media = Media::where('path', $photo->path)->firstOrFail();

        expect(Media::count())->toBe(2)
            ->and($media->title)->toBe('Fed holds rates steady')
            ->and($media->folder)->toBe('articles/'.now()->format('Y/m'))
            ->and($media->mime)->toBe('image/webp')
            ->and([$media->width, $media->height])->toBe([1600, 900])
            ->and($media->disk)->toBe(SiteMedia::diskName())
            ->and(Media::where('path', $logo->path)->value('folder'))->toBe('branding');

        // Deleting through the library removes the file and the row.
        app(MediaLibraryService::class)->delete($media);

        expect(Storage::disk(SiteMedia::diskName())->exists($photo->path))->toBeFalse()
            ->and(Media::where('path', $photo->path)->exists())->toBeFalse();

        // So does a delete made anywhere else through SiteMedia.
        SiteMedia::delete($logo->path);
        expect(Media::count())->toBe(0);
    });
});

it('lists where a file is used and refuses to delete it while used', function () {
    $this->site->run(function () {
        $library = app(MediaLibraryService::class);
        $cover = $library->upload(UploadedFile::fake()->image('Cover.jpg', 1200, 675));
        $inline = $library->upload(UploadedFile::fake()->image('Chart.png', 800, 400));
        $unused = $library->upload(UploadedFile::fake()->image('Spare.jpg', 400, 300));

        $article = app(ArticleService::class)->create([
            'title' => 'Gold hits a record',
            'body' => '<p>Gold.</p><img src="'.SiteMedia::url($inline->path).'" alt="Chart">',
            'category_id' => Category::where('slug', 'gold')->value('id'),
            'status' => ArticleStatus::Draft,
            'featured_image' => $cover->path,
        ]);
        app(AuthorService::class)->create(['name' => 'Jane Markets', 'avatar' => $cover->path]);
        app(SiteSettingsService::class)->save(['seo' => ['default_og_image' => $cover->path]]);

        $usages = collect($library->usages($cover->path));

        expect($usages->map(fn (MediaUsage $usage) => [$usage->type, $usage->label, $usage->field])->all())->toEqualCanonicalizing([
            [MediaUsage::ARTICLE, 'Gold hits a record', 'featured_image'],
            [MediaUsage::AUTHOR, 'Jane Markets', 'avatar'],
            [MediaUsage::SETTING, 'seo.default_og_image', 'seo.default_og_image'],
        ])
            ->and($library->usages($inline->path)[0]->id)->toBe($article->id)
            ->and($library->usages($inline->path)[0]->field)->toBe('body')
            ->and($library->isUsed($unused->path))->toBeFalse();

        // A used file stays.
        expect(fn () => $library->delete($cover))->toThrow(ValidationException::class);
        expect(SiteMedia::exists($cover->path))->toBeTrue()
            ->and(Media::whereKey($cover->id)->exists())->toBeTrue();

        // A trashed article still counts: it can be restored.
        app(ArticleService::class)->delete($article);
        expect($library->usages($inline->path)[0]->label)->toBe('Gold hits a record (in trash)');

        $library->delete($unused);
        expect(Media::whereKey($unused->id)->exists())->toBeFalse();
    });
});

it('imports files saved before the library with media:sync', function () {
    $disk = Storage::disk(SiteMedia::diskName());
    // Old layout (sites/{id}/...) and the phase 13 layout ({id}/...) are both scanned.
    $disk->put('sites/finance/articles/2026/11/old-market-photo-ab12cd.jpg', UploadedFile::fake()->image('a.jpg', 640, 360)->get());
    $disk->put('sites/finance/videos/launch-trailer-zz99yy.mp4', 'not really a video');
    $disk->put('finance/branding/finance-logo-cc22dd.png', UploadedFile::fake()->image('c.png', 30, 10)->get());
    $disk->put('sites/other-site/branding/logo-aa11bb.png', UploadedFile::fake()->image('b.png', 10, 10)->get());
    $disk->put('gaming/branding/logo-bb33ee.png', UploadedFile::fake()->image('d.png', 10, 10)->get());

    $this->artisan('media:sync')->expectsOutputToContain('3 file(s) added')->assertSuccessful();
    $this->artisan('media:sync', ['site' => 'finance'])->expectsOutputToContain('0 file(s) added')->assertSuccessful();
    $this->artisan('media:sync', ['site' => 'unknown'])->assertFailed();

    $this->site->run(function () {
        $photo = Media::where('path', 'sites/finance/articles/2026/11/old-market-photo-ab12cd.jpg')->firstOrFail();

        expect(Media::count())->toBe(3)
            ->and(Media::where('path', 'finance/branding/finance-logo-cc22dd.png')->value('folder'))->toBe('branding')
            ->and($photo->title)->toBe('Old market photo')
            ->and($photo->folder)->toBe('articles/2026/11')
            ->and($photo->mime)->toBe('image/jpeg')
            ->and([$photo->width, $photo->height])->toBe([640, 360])
            ->and(Media::where('folder', 'videos')->first()?->isImage())->toBeFalse();
    });
});

it('manages the library in the site dashboard', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $this->openSiteDashboard($this->site);

    // Upload two files at once through the library page.
    Livewire::test(ListMedia::class)
        ->callAction('upload', ['files' => [
            UploadedFile::fake()->image('Trading Floor.jpg', 1200, 800),
            UploadedFile::fake()->image('Bull Statue.png', 600, 600),
        ]])
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect(Media::pluck('title')->sort()->values()->all())->toBe(['Bull Statue', 'Trading Floor'])
        ->and(Media::first()->folder)->toStartWith('library/');

    $media = Media::where('title', 'Trading Floor')->firstOrFail();

    // Texts are edited on the file's page, which shows where it is used.
    app(AuthorService::class)->create(['name' => 'Jane Markets', 'avatar' => $media->path]);

    Livewire::test(EditMedia::class, ['record' => $media->getKey()])
        ->assertSee('Jane Markets')
        ->fillForm(['alt' => 'Traders on the floor', 'caption' => 'The trading floor', 'credit' => 'Photo: Reuters'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->callAction('delete')
        ->assertNotified('File not deleted');

    expect($media->fresh()->alt)->toBe('Traders on the floor')
        ->and($media->fresh()->credit)->toBe('Photo: Reuters');

    // The pages answer at the site dashboard URL.
    tenancy()->end();
    $this->get('http://admin.mediaverse.localhost/admin/site/finance/media')->assertOk()->assertSee('Media library')->assertSee('Trading Floor');
    $this->get("http://admin.mediaverse.localhost/admin/site/finance/media/{$media->id}/edit")->assertOk()->assertSee('Where used');
    $this->get('http://admin.mediaverse.localhost/admin/media')->assertNotFound();
});

it('picks a library image as the featured image of an article', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $this->openSiteDashboard($this->site);

    $media = app(MediaLibraryService::class)->upload(UploadedFile::fake()->image('Gold Bars.jpg', 1600, 900));
    app(MediaLibraryService::class)->update($media, ['alt' => 'Gold bars in a vault', 'credit' => 'Photo: AP']);

    Livewire::test(CreateArticle::class)
        ->fillForm([
            'title' => 'Gold climbs again',
            'body' => '<p>Gold climbed.</p>',
            'category_id' => Category::where('slug', 'gold')->value('id'),
            'status' => ArticleStatus::Draft->value,
        ])
        ->callAction(TestAction::make(LibraryPicker::ACTION)->schemaComponent('featured_image'), ['path' => $media->path])
        ->assertHasNoActionErrors()
        ->assertSchemaStateSet(['featured_image_alt' => 'Gold bars in a vault', 'featured_image_credit' => 'Photo: AP'])
        ->call('create')
        ->assertHasNoFormErrors();

    $article = Article::firstOrFail();

    expect($article->featured_image)->toBe($media->path)
        ->and($article->featured_image_alt)->toBe('Gold bars in a vault')
        ->and(app(MediaLibraryService::class)->usages($media->path)[0]->label)->toBe('Gold climbs again')
        ->and(Media::count())->toBe(1); // picking does not copy the file
});
