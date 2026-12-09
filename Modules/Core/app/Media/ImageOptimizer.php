<?php

declare(strict_types=1);

namespace Modules\Core\Media;

use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use Throwable;

/**
 * Turns an uploaded image into a web-ready WebP with Intervention Image
 * (Imagick when the server has it, GD otherwise):
 *  - upright: the EXIF rotation of phone photos is applied;
 *  - never wider than media.images.max_width, never upscaled, aspect ratio kept;
 *  - metadata (EXIF, GPS) stripped;
 *  - photos encoded at a quality where the difference cannot be seen (90 by default);
 *  - graphics (PNG: logos, screenshots, transparency) encoded lossless: same pixels, smaller file;
 *  - an image that is already a small WebP is kept as it is when re-encoding would make it bigger.
 */
class ImageOptimizer
{
    /** Images kept as they are: animations would be lost, vectors cannot be converted. */
    protected const KEEP = ['image/gif', 'image/svg+xml'];

    /** Formats that hold graphics more often than photos: converted without any loss. */
    protected const LOSSLESS = ['image/png', 'image/bmp'];

    public function canConvert(string $mime): bool
    {
        return str_starts_with($mime, 'image/') && ! in_array($mime, self::KEEP, true);
    }

    /**
     * @return array{contents: string, width: int, height: int}|null null when the file is not a readable image
     */
    public function toWebp(string $contents, ?string $mime = null): ?array
    {
        try {
            $image = $this->manager()->read($contents);
        } catch (Throwable) {
            return null;
        }

        $originalWidth = $image->width();
        $maxWidth = (int) config('media.images.max_width', 2000);

        if ($maxWidth > 0) {
            $image->scaleDown(width: $maxWidth);
        }

        $webp = $this->encode($image, $mime);

        // Already a WebP and not resized: keep the original if it is the smaller file.
        if ($mime === 'image/webp' && $image->width() === $originalWidth && strlen($webp) >= strlen($contents)) {
            $webp = $contents;
        }

        return ['contents' => $webp, 'width' => $image->width(), 'height' => $image->height()];
    }

    /**
     * A smaller WebP copy of an image, $width pixels wide at most (never upscaled), for srcset.
     *
     * @return array{contents: string, width: int, height: int}|null null when the file is not a readable image
     */
    public function resizedWebp(string $contents, int $width): ?array
    {
        try {
            $image = $this->manager()->read($contents);
        } catch (Throwable) {
            return null;
        }

        $image->scaleDown(width: $width);

        return [
            'contents' => (string) $image->toWebp(quality: (int) config('media.images.sizes_quality', 80), strip: true),
            'width' => $image->width(),
            'height' => $image->height(),
        ];
    }

    /** @return array{width: int, height: int}|null */
    public function size(string $contents): ?array
    {
        $info = @getimagesizefromstring($contents);

        return $info === false ? null : ['width' => (int) $info[0], 'height' => (int) $info[1]];
    }

    protected function encode(ImageInterface $image, ?string $mime): string
    {
        // Quality 100 is WebP's lossless mode in Intervention.
        $quality = in_array($mime, self::LOSSLESS, true) ? 100 : (int) config('media.images.quality', 90);

        return (string) $image->toWebp(quality: $quality, strip: true);
    }

    protected function manager(): ImageManager
    {
        return new ImageManager(
            extension_loaded('imagick') ? new ImagickDriver : new GdDriver,
            autoOrientation: true,
            strip: true,
        );
    }
}
