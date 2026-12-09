<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Core\Enums\MediaFolder;
use Modules\Core\Events\MediaDeleted;
use Modules\Core\Events\MediaStored;
use Modules\Core\Media\Contracts\MediaUsageChecker;
use Modules\Core\Media\ImageOptimizer;
use Modules\Core\Media\ImageSizes;
use Modules\Core\Media\StoredFile;
use RuntimeException;

/**
 * The one place site media (images, videos, files) is saved, read and deleted.
 * Every upload in the codebase goes through here, so moving storage (local disk → Cloudflare R2)
 * is one switch in the admin: Integrations › Storage (config/media.php).
 *
 * - Files go to {site_id}/{folder}/ on the media disk (finance/branding/..., finance/articles/2026/12/...);
 *   only the folders of MediaFolder are allowed. Central files (no site selected) go to platform/.
 *   Files saved before phase 13 live under sites/{site_id}/...; they keep working because every URL is
 *   built from the stored path (media:move-to-r2 moves them to the new layout).
 * - Photos are converted to WebP and scaled down (ImageOptimizer), and get smaller WebP copies for
 *   srcset next to them (ImageSizes: x.w480.webp, x.w800.webp, ...), deleted with the original.
 * - File names are SEO friendly: the title or original name as a slug, plus a short random part.
 * - Files are written with a long cache header and their content type (good for R2 / CDN caching).
 * - Each save dispatches MediaStored and each delete MediaDeleted, so the Media module keeps the
 *   site's media library in step without Core depending on it.
 *
 * Admin forms use Modules\Core\Filament\MediaUpload, which calls store().
 */
class SiteMedia
{
    /** Root folder of central files that belong to no site. */
    public const PLATFORM_ROOT = 'platform';

    /** Root folder of the layout used before phase 13: sites/{site_id}/{folder}/... */
    public const LEGACY_ROOT = 'sites';

    /** Names a site id cannot have, because they are root folders on the media disk. */
    public const RESERVED_ROOTS = [self::PLATFORM_ROOT, self::LEGACY_ROOT];

    /** File names never change (random part), so browsers and the CDN may keep them for a year. */
    public const CACHE_CONTROL = 'public, max-age=31536000, immutable';

    public static function diskName(): string
    {
        return (string) config('media.disk', 'public');
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(self::diskName());
    }

    /**
     * Where files of $folder go for the current site: "finance/branding", "finance/articles/2026/12".
     * Without a selected site (central files) and for the platform folder: "platform/...".
     *
     * @throws \InvalidArgumentException for a folder that is not in MediaFolder
     */
    public static function directory(MediaFolder|string $folder): string
    {
        $folder = MediaFolder::fromName($folder);

        if ($folder === MediaFolder::Platform) {
            return self::PLATFORM_ROOT;
        }

        $root = tenancy()->initialized ? self::siteRoot() : self::PLATFORM_ROOT;

        return $root.'/'.self::subFolder($folder);
    }

    /** The current site's root folder on the media disk: its id ("finance"). */
    public static function siteRoot(): string
    {
        if (! tenancy()->initialized) {
            throw new RuntimeException('Site media needs a selected site.');
        }

        return (string) tenant()->getTenantKey();
    }

    /**
     * Every root folder that can hold files of the site: the current layout and the old one.
     *
     * @return list<string> e.g. ["finance", "sites/finance"]
     */
    public static function siteRoots(?string $siteId = null): array
    {
        $siteId ??= self::siteRoot();

        return [$siteId, self::LEGACY_ROOT.'/'.$siteId];
    }

    /**
     * Save an uploaded file in the site's folder. $name (e.g. the article title) becomes the file name.
     */
    public static function store(UploadedFile $file, MediaFolder|string $folder, ?string $name = null, bool $optimize = true): StoredFile
    {
        $name = filled($name) ? $name : pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $extension = $file->guessExtension() ?: $file->getClientOriginalExtension();

        return self::storeContents($file->get(), $folder, $name, $file->getMimeType() ?: 'application/octet-stream', $extension, $optimize);
    }

    /**
     * Save file contents (a download, a generated image) the same way as an upload.
     * $optimize = false keeps the original format (favicons).
     */
    public static function storeContents(string $contents, MediaFolder|string $folder, string $name, string $mime, ?string $extension = null, bool $optimize = true): StoredFile
    {
        $folder = MediaFolder::fromName($folder);
        $optimizer = app(ImageOptimizer::class);
        $base = self::directory($folder).'/'.self::fileName($name);

        if ($optimize && $optimizer->canConvert($mime) && ($webp = $optimizer->toWebp($contents, $mime)) !== null) {
            $path = $base.'.webp';
            self::put($path, $webp['contents'], 'image/webp');
            self::makeSizes($path, $webp['contents']);

            return self::stored(new StoredFile($path, 'image/webp', strlen($webp['contents']), $webp['width'], $webp['height']), $name);
        }

        $path = $base.'.'.strtolower($extension ?: Str::afterLast($mime, '/'));
        self::put($path, $contents, $mime);
        $size = str_starts_with($mime, 'image/') ? $optimizer->size($contents) : null;

        return self::stored(new StoredFile($path, $mime, strlen($contents), $size['width'] ?? null, $size['height'] ?? null), $name);
    }

    /**
     * Write contents at an exact path of the media disk (or of $disk), with the cache header and
     * content type. Used by store() and by media:move-to-r2, which keeps the file names.
     *
     * @throws RuntimeException when the disk refuses the file
     */
    public static function put(string $path, string $contents, string $mime, ?Filesystem $disk = null): void
    {
        $written = ($disk ?? self::disk())->put($path, $contents, self::writeOptions($mime));

        if ($written === false) {
            throw new RuntimeException("The file {$path} could not be saved on the media disk. Check the storage settings (Platform health).");
        }
    }

    /**
     * Write a stream (a big file copied from another disk) the same way as put().
     *
     * @param  resource  $stream
     *
     * @throws RuntimeException when the disk refuses the file
     */
    public static function putStream(string $path, $stream, string $mime, ?Filesystem $disk = null): void
    {
        $written = ($disk ?? self::disk())->writeStream($path, $stream, self::writeOptions($mime));

        if ($written === false) {
            throw new RuntimeException("The file {$path} could not be saved on the media disk. Check the storage settings (Platform health).");
        }
    }

    /**
     * Options for every write: public, cached for a year, with the right content type.
     * The local disk only uses "visibility"; the S3 driver (Cloudflare R2) sends all of them.
     *
     * @return array<string, string>
     */
    public static function writeOptions(string $mime): array
    {
        return [
            'visibility' => 'public',
            'CacheControl' => self::CACHE_CONTROL,
            'ContentType' => $mime,
        ];
    }

    /**
     * Every file of the current site on the media disk, in both layouts
     * (paths like finance/articles/2026/12/x.webp and sites/finance/articles/x.webp).
     * $disk: another disk than the media disk (media:move-to-r2 reads the local one).
     *
     * @return list<string>
     */
    public static function allFiles(?Filesystem $disk = null): array
    {
        $disk ??= self::disk();
        $files = [];

        foreach (self::siteRoots() as $root) {
            foreach ($disk->allFiles($root) as $path) {
                if (! str_starts_with(basename($path), '.')) {
                    $files[] = $path;
                }
            }
        }

        return array_values(array_unique($files));
    }

    /** Whether the path is a file of the current site (either layout). */
    public static function ownsPath(?string $path): bool
    {
        return tenancy()->initialized && self::relativePath($path) !== null;
    }

    /**
     * The path inside the site's root, for either layout:
     * "finance/articles/2026/12/x.webp" and "sites/finance/articles/2026/12/x.webp" → "articles/2026/12/x.webp".
     * Null when the path is not a file of the current site.
     */
    public static function relativePath(?string $path, ?string $siteId = null): ?string
    {
        if (blank($path) || str_starts_with($path, 'http')) {
            return null;
        }

        foreach (self::siteRoots($siteId) as $root) {
            if (str_starts_with($path, $root.'/')) {
                return substr($path, strlen($root) + 1);
            }
        }

        return null;
    }

    /**
     * The media paths of the current site found in a piece of HTML (images in an article or page
     * text: the editor stores the path in data-id and the URL in src). Both layouts are found.
     *
     * @return list<string>
     */
    public static function pathsIn(mixed $html): array
    {
        if (! is_string($html) || $html === '' || ! tenancy()->initialized) {
            return [];
        }

        $site = preg_quote(self::siteRoot(), '~');
        $folders = implode('|', array_map(fn (MediaFolder $folder): string => preg_quote($folder->value, '~'), MediaFolder::cases()));
        // New layout: {site}/{allowed folder}/...; old layout: sites/{site}/{any folder}/...
        $pattern = '~(?<![A-Za-z0-9_\-])(?:'.preg_quote(self::LEGACY_ROOT, '~').'/'.$site.'/[A-Za-z0-9_\-]+|'.$site.'/(?:'.$folders.'))/[A-Za-z0-9._/\-]+~';

        preg_match_all($pattern, $html, $matches);

        return array_values(array_unique(array_map(fn (string $path): string => rtrim($path, './'), $matches[0])));
    }

    /** What a file already on the disk is: type, size and, for images, dimensions. */
    public static function describe(string $path, ?Filesystem $disk = null): StoredFile
    {
        $disk ??= self::disk();

        try {
            $mime = (string) $disk->mimeType($path);
        } catch (\Throwable) {
            $mime = '';
        }

        $mime = $mime !== '' ? $mime : 'application/octet-stream';
        $size = str_starts_with($mime, 'image/') ? app(ImageOptimizer::class)->size((string) $disk->get($path)) : null;

        return new StoredFile($path, $mime, (int) $disk->size($path), $size['width'] ?? null, $size['height'] ?? null);
    }

    /** Public URL of a stored file (full URLs are returned as they are). */
    public static function url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        return str_starts_with($path, 'http') ? $path : self::disk()->url($path);
    }

    public static function exists(?string $path): bool
    {
        return filled($path) && ! str_starts_with($path, 'http') && self::disk()->exists($path);
    }

    public static function delete(?string $path): void
    {
        if (filled($path) && ! str_starts_with($path, 'http')) {
            self::disk()->delete($path);
            app(ImageSizes::class)->delete($path);

            MediaDeleted::dispatch($path);
        }
    }

    /**
     * Files an item no longer uses (a replaced logo, the photo of a deleted author): each one is
     * deleted unless something else of the site still uses it (the library lets one file be used
     * in many places). Call it after the item is saved or deleted. Paths that are not files of the
     * current site (full URLs, other sites) are left alone.
     */
    public static function release(?string ...$paths): void
    {
        if (! tenancy()->initialized) {
            return;
        }

        $checker = app(MediaUsageChecker::class);

        foreach (array_unique(array_filter($paths, fn (?string $path): bool => self::ownsPath($path))) as $path) {
            if (! $checker->isUsed($path)) {
                self::delete($path);
            }
        }
    }

    /** "Fed Holds Rates Steady!" → "fed-holds-rates-steady-k3x9qa" (unique, readable by search engines). */
    public static function fileName(string $name): string
    {
        $slug = Str::slug(Str::limit($name, 70, '')) ?: 'file';

        return $slug.'-'.Str::lower(Str::random(6));
    }

    /** "articles/2026/12", "branding", ... (the part after the site's root). */
    protected static function subFolder(MediaFolder $folder): string
    {
        return $folder->byMonth() ? $folder->value.'/'.now()->format('Y/m') : $folder->value;
    }

    /** The srcset copies of a just saved image. A failure never stops the upload: media:sizes can make them later. */
    protected static function makeSizes(string $path, string $contents): void
    {
        try {
            app(ImageSizes::class)->make($path, $contents);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    protected static function stored(StoredFile $file, string $name): StoredFile
    {
        // The folder as the library shows it: the part after the root ("articles/2026/12", "branding").
        MediaStored::dispatch($file, Str::after(dirname($file->path), '/'), $name);

        return $file;
    }
}
