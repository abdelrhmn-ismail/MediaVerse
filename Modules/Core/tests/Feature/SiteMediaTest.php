<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Support\SiteMedia;

/** Phase 11: every upload goes through SiteMedia (media disk, WebP, SEO file names). */
it('saves uploads on the media disk as WebP with SEO file names', function () {
    config(['media.disk' => 'r2']); // the disk is a config switch; faked here
    Storage::fake('r2');
    $site = $this->createSite('finance');

    $site->run(function () {
        // A big phone photo: converted to WebP, scaled down, named after the given title.
        $photo = SiteMedia::store(UploadedFile::fake()->image('IMG_1234.JPG', 3000, 2000), 'articles/2026/12', 'Fed Holds Rates Steady!');

        expect($photo->path)->toStartWith('sites/finance/articles/2026/12/fed-holds-rates-steady-')->toEndWith('.webp')
            ->and($photo->mime)->toBe('image/webp')
            ->and([$photo->width, $photo->height])->toBe([2000, 1333])
            ->and(substr(Storage::disk('r2')->get($photo->path), 8, 4))->toBe('WEBP');

        // Without a title the original name is used, as a slug.
        expect(SiteMedia::store(UploadedFile::fake()->image('My Team Photo.png', 400, 300), 'authors')->path)
            ->toStartWith('sites/finance/authors/my-team-photo-')->toEndWith('.webp');

        // Favicons keep their format; GIFs are kept (animation).
        expect(SiteMedia::store(UploadedFile::fake()->image('icon.png', 48, 48), 'branding', 'favicon', optimize: false)->path)->toEndWith('.png')
            ->and(SiteMedia::store(UploadedFile::fake()->image('dance.gif', 100, 100), 'articles')->path)->toEndWith('.gif');

        // Videos are stored as they are.
        $video = SiteMedia::store(UploadedFile::fake()->create('Launch Trailer.mp4', 200, 'video/mp4'), 'videos');
        expect($video->path)->toStartWith('sites/finance/videos/launch-trailer-')->toEndWith('.mp4')
            ->and($video->isImage())->toBeFalse();

        expect(SiteMedia::url('https://cdn.example.com/a.webp'))->toBe('https://cdn.example.com/a.webp')
            ->and(SiteMedia::url(null))->toBeNull();

        SiteMedia::delete($photo->path);
        expect(SiteMedia::exists($photo->path))->toBeFalse();
    });
});
