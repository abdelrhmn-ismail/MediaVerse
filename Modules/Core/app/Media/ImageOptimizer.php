<?php

declare(strict_types=1);

namespace Modules\Core\Media;

use GdImage;

/**
 * Turns an uploaded photo into a web-ready WebP: upright (EXIF rotation), scaled down to
 * media.images.max_width, metadata stripped. Uses PHP's GD, no extra package.
 */
class ImageOptimizer
{
    /** Images kept as they are: animations would be lost, vectors cannot be converted. */
    protected const KEEP = ['image/gif', 'image/svg+xml'];

    public function canConvert(string $mime): bool
    {
        return str_starts_with($mime, 'image/') && ! in_array($mime, self::KEEP, true) && function_exists('imagewebp');
    }

    /**
     * @return array{contents: string, width: int, height: int}|null null when the file is not a readable image
     */
    public function toWebp(string $contents): ?array
    {
        $image = @imagecreatefromstring($contents);

        if (! $image instanceof GdImage) {
            return null;
        }

        $image = $this->upright($image, $contents);
        $image = $this->scaleDown($image, (int) config('media.images.max_width', 2000));

        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        imagewebp($image, null, (int) config('media.images.quality', 82));
        $webp = (string) ob_get_clean();

        return ['contents' => $webp, 'width' => imagesx($image), 'height' => imagesy($image)];
    }

    /** @return array{width: int, height: int}|null */
    public function size(string $contents): ?array
    {
        $info = @getimagesizefromstring($contents);

        return $info === false ? null : ['width' => (int) $info[0], 'height' => (int) $info[1]];
    }

    protected function scaleDown(GdImage $image, int $maxWidth): GdImage
    {
        $width = imagesx($image);

        if ($maxWidth <= 0 || $width <= $maxWidth) {
            return $image;
        }

        $height = (int) round(imagesy($image) * $maxWidth / $width);
        $scaled = imagecreatetruecolor($maxWidth, $height);
        imagealphablending($scaled, false);
        imagesavealpha($scaled, true);
        imagecopyresampled($scaled, $image, 0, 0, 0, 0, $maxWidth, $height, $width, imagesy($image));

        return $scaled;
    }

    /** Phone photos are often stored sideways with an EXIF "orientation" flag; apply it. */
    protected function upright(GdImage $image, string $contents): GdImage
    {
        if (! function_exists('exif_read_data') || ! str_starts_with($contents, "\xFF\xD8")) {
            return $image;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($contents));
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }
}
