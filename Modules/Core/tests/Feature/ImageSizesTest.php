<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Enums\MediaFolder;
use Modules\Core\Media\ImageSizes;
use Modules\Core\Support\SiteMedia;
use Modules\Media\Models\Media;
use Modules\Media\Services\MediaLibraryService;

/** Phase 17 step 7: responsive images (srcset copies made on save, media:sizes, preload of the LCP image). */
beforeEach(function () {
    config(['media.disk' => 'r2', 'media.images.sizes' => [480, 800, 1200]]);
    Storage::fake('r2');
    $this->travelTo(Carbon::parse('2026-12-09 10:00'));
});

it('makes smaller WebP copies when an image is saved and deletes them with it', function () {
    $site = $this->createSite('finance');

    $site->run(function () {
        $photo = SiteMedia::store(UploadedFile::fake()->image('market.jpg', 1600, 900), MediaFolder::Articles, 'Markets close higher');
        $base = substr($photo->path, 0, -strlen('.webp'));

        foreach ([480, 800, 1200] as $width) {
            expect(Storage::disk('r2')->exists("{$base}.w{$width}.webp"))->toBeTrue()
                ->and(getimagesizefromstring(Storage::disk('r2')->get("{$base}.w{$width}.webp"))[0])->toBe($width);
        }

        // A narrow image is never upscaled: its copies keep its own width, listed once in srcset.
        $small = SiteMedia::store(UploadedFile::fake()->image('small.png', 500, 300), MediaFolder::Authors, 'Jane');
        expect(ImageSizes::srcsetFor(SiteMedia::url($small->path)))->toContain('480w')->toContain('500w')->not->toContain('800w');

        // srcset of the big one: the three copies, smallest first.
        $srcset = ImageSizes::srcsetFor(SiteMedia::url($photo->path));
        expect($srcset)->toContain($base.'.w480.webp 480w')->toContain('.w800.webp 800w')->toContain('.w1200.webp 1200w');

        // The copies never show up in the media library.
        app(MediaLibraryService::class)->sync();
        expect(Media::query()->where('path', 'like', '%.w480.webp')->count())->toBe(0);

        // GIFs and SVGs get no copies.
        $gif = SiteMedia::store(UploadedFile::fake()->image('dance.gif', 900, 600), MediaFolder::Articles);
        expect(app(ImageSizes::class)->available($gif->path))->toBe([]);

        SiteMedia::delete($photo->path);
        expect(Storage::disk('r2')->exists("{$base}.w480.webp"))->toBeFalse()
            ->and(ImageSizes::srcsetFor(SiteMedia::url($photo->path)))->toBeNull();
    });
});

it('makes the copies of older images with media:sizes', function () {
    $site = $this->createSite('finance');
    Storage::disk('r2')->put('finance/articles/2026/11/old-photo-ab12cd.jpg', UploadedFile::fake()->image('old.jpg', 1400, 800)->get());
    Storage::disk('r2')->put('sites/finance/branding/logo-cd34ef.png', UploadedFile::fake()->image('logo.png', 300, 100)->get());

    $this->artisan('media:sizes', ['site' => 'finance'])->assertSuccessful();

    expect(Storage::disk('r2')->exists('finance/articles/2026/11/old-photo-ab12cd.w800.webp'))->toBeTrue()
        ->and(Storage::disk('r2')->exists('sites/finance/branding/logo-cd34ef.w480.webp'))->toBeTrue();

    // A second run passes over images that already have their copies.
    $this->artisan('media:sizes', ['site' => 'finance'])->expectsOutputToContain('0 made')->assertSuccessful();
    $this->artisan('media:sizes', ['site' => 'unknown'])->assertFailed();
});

it('uses Unsplash sizes for hot-linked photos and preloads the first main image', function () {
    $site = $this->createSite('finance');
    tenancy()->initialize($site);

    $html = Blade::render('<x-theme::image src="https://images.unsplash.com/photo-1?ixid=a&w=1080" alt="Lead" loading="eager" />'
        .'<x-theme::image src="https://images.unsplash.com/photo-2?w=1080" alt="Second" loading="eager" />'
        .'<x-theme::image src="https://images.unsplash.com/photo-3?w=1080" alt="Card" />'
        .'<x-theme::image src="https://cdn.example.com/a.jpg" alt="Elsewhere" />'
        .'@stack("head")');

    expect($html)->toContain('https://images.unsplash.com/photo-1?ixid=a&amp;w=480&amp;auto=format 480w')
        ->toContain('sizes="(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw"')
        ->toContain('fetchpriority="high"')
        ->and(substr_count($html, 'rel="preload" as="image"'))->toBe(1)
        ->and($html)->toContain('href="https://images.unsplash.com/photo-1?ixid=a&amp;w=1080"')
        // An outside image with no copies: no srcset at all.
        ->and(preg_match('~<img src="https://cdn.example.com/a.jpg"[^>]*srcset~', $html))->toBe(0);

    tenancy()->end();
});
