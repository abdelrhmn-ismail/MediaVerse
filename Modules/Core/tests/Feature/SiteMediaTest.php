<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Media\ImageOptimizer;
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
