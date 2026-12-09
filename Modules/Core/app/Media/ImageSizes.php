<?php

declare(strict_types=1);

namespace Modules\Core\Media;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Modules\Core\Support\SiteMedia;
use Throwable;

/**
 * Smaller WebP copies of site images for responsive images (srcset), next to the original:
 * "finance/articles/2026/12/x.webp" → "finance/articles/2026/12/x.w480.webp", "x.w800.webp", "x.w1200.webp"
 * (widths in config('media.images.sizes'); never upscaled, so a narrow image gets copies of its own width).
 *
 * - Made by SiteMedia when an image is saved; `php artisan media:sizes` makes them for older images.
 * - Deleted with the original (SiteMedia::delete()).
 * - Which images have copies is remembered in the cache (per site and disk), so a page never asks
 *   the disk (R2) more than once in a while.
 * - Hot-linked Unsplash photos get their sizes from Unsplash's own "w" URL parameter.
 */
class ImageSizes
{
    /** Formats that get copies. GIF (animations) and SVG (vectors) are left alone. */
    protected const EXTENSIONS = ['webp', 'jpg', 'jpeg', 'png', 'avif'];

    /** Hosts whose images resize themselves through a "w" URL parameter. */
    protected const RESIZING_HOSTS = ['images.unsplash.com', 'plus.unsplash.com'];

    /** Seconds a "no copies yet" answer is kept before the disk is asked again. */
    protected const MISSING_TTL = 21600;

    public function __construct(protected ImageOptimizer $optimizer)
    {
    }

    /** @return list<int> the widths of the copies, smallest first */
    public function widths(): array
    {
        $widths = array_map('intval', (array) config('media.images.sizes', [480, 800, 1200]));
        $widths = array_values(array_unique(array_filter($widths, fn (int $width): bool => $width > 0)));
        sort($widths);

        return $widths;
    }

    /** "finance/articles/x.webp", 480 → "finance/articles/x.w480.webp" (copies are always WebP). */
    public static function variantPath(string $path, int $width): string
    {
        $dot = strrpos($path, '.');
        $base = $dot === false || $dot < (int) strrpos($path, '/') ? $path : substr($path, 0, $dot);

        return $base.'.w'.$width.'.webp';
    }

    /** Whether the path is a copy made here (never shown in the media library). */
    public static function isVariant(string $path): bool
    {
        return (bool) preg_match('~\.w\d+\.webp$~', $path);
    }

    /** Whether the file at $path is an image that gets copies. */
    public function supports(string $path): bool
    {
        return ! self::isVariant($path)
            && ! str_starts_with($path, 'http')
            && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::EXTENSIONS, true);
    }

    /**
     * Makes the copies of one image. $contents saves reading the file again (just uploaded).
     *
     * @return array<int, int> nominal width => real width of each copy made (empty when the file is not an image)
     */
    public function make(string $path, ?string $contents = null, ?Filesystem $disk = null): array
    {
        if (! $this->supports($path)) {
            return [];
        }

        $disk ??= SiteMedia::disk();
        $contents ??= (string) $disk->get($path);
        $made = [];

        foreach ($this->widths() as $width) {
            $copy = $this->optimizer->resizedWebp($contents, $width);

            if ($copy === null) {
                return [];
            }

            SiteMedia::put(self::variantPath($path, $width), $copy['contents'], 'image/webp', $disk);
            $made[$width] = $copy['width'];
        }

        Cache::forever($this->cacheKey($path), $made);

        return $made;
    }

    /** Whether the copies of an image are on the disk (the largest one is checked). */
    public function has(string $path): bool
    {
        $widths = $this->widths();

        return $widths !== [] && $this->supports($path) && SiteMedia::disk()->exists(self::variantPath($path, (int) end($widths)));
    }

    /** Deletes the copies of an image (called when the original is deleted). */
    public function delete(string $path): void
    {
        if (! $this->supports($path)) {
            return;
        }

        try {
            SiteMedia::disk()->delete(array_map(fn (int $width): string => self::variantPath($path, $width), $this->widths()));
        } catch (Throwable) {
            // A copy that cannot be deleted is only a few kilobytes left behind.
        }

        Cache::forget($this->cacheKey($path));
    }

    /**
     * The copies of an image on the media disk, from the cache (the disk is asked once in a while).
     *
     * @return array<int, int> nominal width => real width
     */
    public function available(string $path): array
    {
        if (! $this->supports($path)) {
            return [];
        }

        $key = $this->cacheKey($path);
        $known = Cache::get($key);

        if (is_array($known)) {
            return $known;
        }

        try {
            $found = $this->has($path) ? array_combine($this->widths(), $this->widths()) : [];
        } catch (Throwable) {
            $found = [];
        }

        $found === [] ? Cache::put($key, [], self::MISSING_TTL) : Cache::forever($key, $found);

        return $found;
    }

    /**
     * The srcset of an image URL, or null when there is nothing smaller to offer:
     * a site image with copies ("…x.w480.webp 480w, …x.w800.webp 800w, …"), or an Unsplash photo
     * ("…&w=480 480w, …&w=800 800w, …").
     */
    public function srcset(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        $candidates = [];

        if (in_array(parse_url($url, PHP_URL_HOST), self::RESIZING_HOSTS, true)) {
            foreach ($this->widths() as $width) {
                $candidates[$width] = $this->withWidth($url, $width);
            }
        } elseif (($path = $this->pathOf($url)) !== null) {
            foreach ($this->available($path) as $width => $real) {
                // A narrow original gives copies of the same width: list each real width once.
                $candidates[$real] ??= SiteMedia::url(self::variantPath($path, (int) $width));
            }
        }

        if ($candidates === []) {
            return null;
        }

        ksort($candidates);

        return implode(', ', array_map(fn (int $width, string $src): string => $src.' '.$width.'w', array_keys($candidates), $candidates));
    }

    /** Static shortcut for views: the srcset of an image URL. */
    public static function srcsetFor(?string $url): ?string
    {
        return app(self::class)->srcset($url);
    }

    /**
     * Makes the missing copies of every image of the current site (media:sizes).
     * $force makes them again (after changing the widths).
     *
     * @param  (callable(string, string): void)|null  $progress  called with the path and "made", "skipped" or "failed"
     * @return array{made: int, skipped: int, failed: int}
     */
    public function makeForCurrentSite(bool $force = false, ?callable $progress = null): array
    {
        $counts = ['made' => 0, 'skipped' => 0, 'failed' => 0];

        foreach (SiteMedia::allFiles() as $path) {
            if (! $this->supports($path)) {
                continue;
            }

            if (! $force && $this->has($path)) {
                $result = 'skipped';
                Cache::forget($this->cacheKey($path));
            } else {
                try {
                    $result = $this->make($path) === [] ? 'failed' : 'made';
                } catch (Throwable) {
                    $result = 'failed';
                }
            }

            $counts[$result]++;

            if ($progress !== null) {
                $progress($path, $result);
            }
        }

        return $counts;
    }

    /** The media disk path of a URL of that disk ("https://…/finance/articles/x.webp" → "finance/articles/x.webp"). */
    protected function pathOf(string $url): ?string
    {
        $base = (string) SiteMedia::url('__mv__');
        $base = substr($base, 0, -strlen('__mv__'));

        return $base !== '' && str_starts_with($url, $base) ? rawurldecode(substr($url, strlen($base))) : null;
    }

    /** The URL with its "w" parameter set (other parameters kept). */
    protected function withWidth(string $url, int $width): string
    {
        $parts = parse_url($url);
        parse_str($parts['query'] ?? '', $query);
        $query['w'] = $width;
        $query['auto'] ??= 'format';

        return ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '').($parts['path'] ?? '').'?'.http_build_query($query);
    }

    protected function cacheKey(string $path): string
    {
        return 'media_sizes.'.SiteMedia::diskName().'.'.md5($path);
    }
}
