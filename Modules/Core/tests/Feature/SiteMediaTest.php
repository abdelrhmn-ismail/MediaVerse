<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Modules\Authors\Services\AuthorService;
use Modules\Core\Enums\MediaFolder;
use Modules\Core\Media\ImageOptimizer;
use Modules\Core\Support\SiteMedia;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 11: every upload goes through SiteMedia (media disk, WebP, SEO file names). Phase 13: {site}/{folder} layout. */
it('saves uploads in the site folder as WebP with SEO file names', function () {
    config(['media.disk' => 'r2']); // the disk is a config switch; faked here
    Storage::fake('r2');
    $this->travelTo(Carbon::parse('2026-12-07 10:00'));
    $site = $this->createSite('finance');

    $site->run(function () {
        // A big phone photo: converted to WebP, scaled down, named after the given title, by year/month.
        $photo = SiteMedia::store(UploadedFile::fake()->image('IMG_1234.JPG', 3000, 2000), MediaFolder::Articles, 'Fed Holds Rates Steady!');

        expect($photo->path)->toStartWith('finance/articles/2026/12/fed-holds-rates-steady-')->toEndWith('.webp')
            ->and($photo->mime)->toBe('image/webp')
            ->and([$photo->width, $photo->height])->toBe([2000, 1333])
            ->and(substr(Storage::disk('r2')->get($photo->path), 8, 4))->toBe('WEBP');

        // Without a title the original name is used, as a slug. Folders without year/month.
        expect(SiteMedia::store(UploadedFile::fake()->image('My Team Photo.png', 400, 300), 'authors')->path)
            ->toStartWith('finance/authors/my-team-photo-')->toEndWith('.webp');

        // Favicons keep their format; GIFs are kept (animation).
        expect(SiteMedia::store(UploadedFile::fake()->image('icon.png', 48, 48), MediaFolder::Branding, 'favicon', optimize: false)->path)
            ->toStartWith('finance/branding/favicon-')->toEndWith('.png')
            ->and(SiteMedia::store(UploadedFile::fake()->image('dance.gif', 100, 100), MediaFolder::Articles)->path)->toEndWith('.gif');

        // Videos go to the library (by year/month) and are stored as they are.
        $video = SiteMedia::store(UploadedFile::fake()->create('Launch Trailer.mp4', 200, 'video/mp4'), MediaFolder::Library);
        expect($video->path)->toStartWith('finance/library/2026/12/launch-trailer-')->toEndWith('.mp4')
            ->and($video->isImage())->toBeFalse();

        expect(SiteMedia::url('https://cdn.example.com/a.webp'))->toBe('https://cdn.example.com/a.webp')
            ->and(SiteMedia::url(null))->toBeNull();

        SiteMedia::delete($photo->path);
        expect(SiteMedia::exists($photo->path))->toBeFalse();
    });
});

it('only accepts the known folders and keeps central files in platform/', function () {
    Storage::fake(SiteMedia::diskName());
    $this->travelTo(Carbon::parse('2026-12-07 10:00'));
    $site = $this->createSite('finance');

    expect(array_column(MediaFolder::cases(), 'value'))->toBe(['articles', 'branding', 'authors', 'pages', 'library', 'categories', 'seo', 'platform']);

    $site->run(function () {
        expect(SiteMedia::directory(MediaFolder::Articles))->toBe('finance/articles/2026/12')
            ->and(SiteMedia::directory('library'))->toBe('finance/library/2026/12')
            ->and(SiteMedia::directory('branding'))->toBe('finance/branding')
            ->and(SiteMedia::directory('pages'))->toBe('finance/pages')
            ->and(SiteMedia::directory(MediaFolder::Platform))->toBe('platform');

        // Anything else is refused, sub-folders and the old names included.
        foreach (['videos', 'demo', 'articles/content', '../gaming', ''] as $folder) {
            expect(fn () => SiteMedia::directory($folder))->toThrow(InvalidArgumentException::class);
            expect(fn () => SiteMedia::storeContents('x', $folder, 'x', 'text/plain', 'txt'))->toThrow(InvalidArgumentException::class);
        }
    });

    // No site selected: central files go to platform/.
    expect(SiteMedia::directory('branding'))->toBe('platform/branding')
        ->and(SiteMedia::storeContents('logo', MediaFolder::Platform, 'Platform logo', 'text/plain', 'txt')->path)
        ->toStartWith('platform/platform-logo-')->toEndWith('.txt');
});

it('still reads files stored in the old sites/{id} layout', function () {
    Storage::fake(SiteMedia::diskName());
    $site = $this->createSite('finance');
    Storage::disk(SiteMedia::diskName())->put('sites/finance/branding/logo-ab12cd.png', 'png');
    Storage::disk(SiteMedia::diskName())->put('finance/authors/jane-cd34ef.webp', 'webp');
    Storage::disk(SiteMedia::diskName())->put('gaming/authors/other-site-ef56gh.webp', 'webp');

    $site->run(function () {
        expect(SiteMedia::url('sites/finance/branding/logo-ab12cd.png'))->toEndWith('/sites/finance/branding/logo-ab12cd.png')
            ->and(SiteMedia::exists('sites/finance/branding/logo-ab12cd.png'))->toBeTrue()
            ->and(SiteMedia::allFiles())->toEqualCanonicalizing(['finance/authors/jane-cd34ef.webp', 'sites/finance/branding/logo-ab12cd.png'])
            ->and(SiteMedia::relativePath('sites/finance/branding/logo-ab12cd.png'))->toBe('branding/logo-ab12cd.png')
            ->and(SiteMedia::relativePath('finance/articles/2026/12/x.webp'))->toBe('articles/2026/12/x.webp')
            ->and(SiteMedia::ownsPath('gaming/authors/other-site-ef56gh.webp'))->toBeFalse()
            ->and(SiteMedia::ownsPath('https://cdn.example.com/finance/a.webp'))->toBeFalse();

        // Images in editor text, in both layouts (path in data-id, URL in src).
        $html = '<p>Text</p><img src="/storage/sites/finance/articles/content/2026/11/old-ab12cd.webp" data-id="sites/finance/articles/content/2026/11/old-ab12cd.webp">'
            .'<img src="https://media.example.com/finance/articles/2026/12/new-cd34ef.webp" data-id="finance/articles/2026/12/new-cd34ef.webp">'
            .'<img src="https://media.example.com/gaming/articles/2026/12/other-ef56gh.webp">';

        expect(SiteMedia::pathsIn($html))->toEqualCanonicalizing([
            'sites/finance/articles/content/2026/11/old-ab12cd.webp',
            'finance/articles/2026/12/new-cd34ef.webp',
        ]);
    });
});

it('deletes a replaced or removed file unless something else uses it', function () {
    Storage::fake(SiteMedia::diskName());
    $site = $this->createSite('finance');

    $site->run(function () {
        $settings = app(SiteSettingsService::class);
        $authors = app(AuthorService::class);
        $png = fn (string $name): string => UploadedFile::fake()->image($name, 300, 100)->get();

        // The logo is replaced: the old file goes.
        $oldLogo = SiteMedia::storeContents($png('a.png'), MediaFolder::Branding, 'Logo', 'image/png', 'png')->path;
        $newLogo = SiteMedia::storeContents($png('b.png'), MediaFolder::Branding, 'Logo', 'image/png', 'png')->path;
        $settings->save(['branding' => ['logo' => $oldLogo, 'tagline' => 'Markets']]);
        $settings->save(['branding' => ['logo' => $newLogo, 'tagline' => 'Markets']]);

        expect(SiteMedia::exists($oldLogo))->toBeFalse()
            ->and(SiteMedia::exists($newLogo))->toBeTrue();

        // A photo shared by two authors (picked from the library) stays until the last one lets it go.
        $photo = SiteMedia::storeContents($png('c.png'), MediaFolder::Authors, 'Jane', 'image/png', 'png')->path;
        $jane = $authors->create(['name' => 'Jane Markets', 'avatar' => $photo]);
        $john = $authors->create(['name' => 'John Markets', 'avatar' => $photo]);

        $authors->update($jane, ['avatar' => null]);
        expect(SiteMedia::exists($photo))->toBeTrue();

        $authors->delete($john);
        expect(SiteMedia::exists($photo))->toBeFalse();

        // Files of other sites and full URLs are never touched.
        Storage::disk(SiteMedia::diskName())->put('gaming/authors/x-ab12cd.webp', 'webp');
        SiteMedia::release('gaming/authors/x-ab12cd.webp', 'https://cdn.example.com/a.webp', null);
        expect(Storage::disk(SiteMedia::diskName())->exists('gaming/authors/x-ab12cd.webp'))->toBeTrue();
    });
});

it('deletes article images when they are replaced or the article is deleted for good', function () {
    Storage::fake(SiteMedia::diskName());
    $site = $this->createSite('finance', ['niche' => \Modules\Core\Enums\SiteNiche::Business]);

    $site->run(function () {
        $articles = app(\Modules\Articles\Services\ArticleService::class);
        $jpg = fn (string $name): string => UploadedFile::fake()->image($name, 640, 360)->get();
        $first = SiteMedia::storeContents($jpg('a.jpg'), MediaFolder::Articles, 'Cover one', 'image/jpeg', 'jpg')->path;
        $second = SiteMedia::storeContents($jpg('b.jpg'), MediaFolder::Articles, 'Cover two', 'image/jpeg', 'jpg')->path;
        $inline = SiteMedia::storeContents($jpg('c.jpg'), MediaFolder::Articles, 'Chart', 'image/jpeg', 'jpg')->path;

        $article = $articles->create([
            'title' => 'Gold hits a record',
            'body' => '<p>Gold.</p><img src="'.SiteMedia::url($inline).'" data-id="'.$inline.'" alt="Chart">',
            'category_id' => \Modules\Articles\Models\Category::where('slug', 'gold')->value('id'),
            'status' => \Modules\Articles\Enums\ArticleStatus::Draft,
            'featured_image' => $first,
        ]);

        // New featured image: the old one goes.
        $article = $articles->update($article, ['featured_image' => $second]);
        expect(SiteMedia::exists($first))->toBeFalse()
            ->and(SiteMedia::exists($second))->toBeTrue();

        // In the trash the files stay (the article can be restored); deleted for good, they go.
        $articles->delete($article);
        expect(SiteMedia::exists($second))->toBeTrue()
            ->and(SiteMedia::exists($inline))->toBeTrue();

        $articles->forceDelete($article);
        expect(SiteMedia::exists($second))->toBeFalse()
            ->and(SiteMedia::exists($inline))->toBeFalse();
    });
});

it('refuses site ids that are media root folders', function () {
    expect(fn () => app(\Modules\Sites\Services\SiteService::class)->create(['id' => 'platform', 'name' => 'Platform', 'theme' => 'base']))
        ->toThrow(\Illuminate\Validation\ValidationException::class);
});

it('optimizes images without losing quality', function () {
    $optimizer = app(ImageOptimizer::class);
    $encode = function (Closure $write): string {
        ob_start();
        $write();

        return (string) ob_get_clean();
    };

    // A PNG graphic with transparency: lossless WebP, every pixel the same, smaller file.
    $logo = imagecreatetruecolor(600, 300);
    imagesavealpha($logo, true);
    imagefill($logo, 0, 0, imagecolorallocatealpha($logo, 0, 0, 0, 127));
    imagefilledrectangle($logo, 50, 50, 550, 250, imagecolorallocate($logo, 30, 80, 200));
    $png = $encode(fn () => imagepng($logo));
    $webp = $optimizer->toWebp($png, 'image/png');
    $decoded = imagecreatefromstring($webp['contents']);

    expect(strlen($webp['contents']))->toBeLessThan(strlen($png))
        ->and(imagecolorat($decoded, 10, 10))->toBe(imagecolorat($logo, 10, 10))
        ->and(imagecolorat($decoded, 300, 150))->toBe(imagecolorat($logo, 300, 150));

    // Small images are never upscaled.
    $small = $encode(fn () => imagejpeg(imagecreatetruecolor(320, 200), null, 90));
    expect($optimizer->toWebp($small, 'image/jpeg'))->toMatchArray(['width' => 320, 'height' => 200]);

    // An already small WebP is kept when re-encoding would not make it smaller.
    $noise = imagecreatetruecolor(100, 100);
    for ($i = 0; $i < 3000; $i++) {
        imagesetpixel($noise, random_int(0, 99), random_int(0, 99), random_int(0, 0xFFFFFF));
    }
    $tiny = $encode(fn () => imagewebp($noise, null, 10));
    expect($optimizer->toWebp($tiny, 'image/webp')['contents'])->toBe($tiny);

    // Not an image: left alone.
    expect($optimizer->toWebp('not an image', 'image/jpeg'))->toBeNull();
});
