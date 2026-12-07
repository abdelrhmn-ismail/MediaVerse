<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Core\Events\MediaDeleted;
use Modules\Core\Events\MediaStored;
use Modules\Core\Media\ImageOptimizer;
use Modules\Core\Media\StoredFile;
use RuntimeException;

/**
 * The one place site media (images, videos, files) is saved, read and deleted.
 * Every upload in the codebase goes through here, so moving storage (local disk → Cloudflare R2)
 * is a config change: MEDIA_DISK (config/media.php).
 *
 * - Files go to sites/{site_id}/{folder}/ on the media disk.
 * - Photos are converted to WebP and scaled down (ImageOptimizer).
 * - File names are SEO friendly: the title or original name as a slug, plus a short random part.
 * - Each save dispatches MediaStored and each delete MediaDeleted, so the Media module keeps the
 *   site's media library in step without Core depending on it.
 *
 * Admin forms use Modules\Core\Filament\MediaUpload, which calls store().
 */
class SiteMedia
{
    public static function diskName(): string
    {
        return (string) config('media.disk', 'public');
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(self::diskName());
    }

    public static function directory(string $folder): string
    {
        if (! tenancy()->initialized) {
            throw new RuntimeException('Site media needs a selected site.');
        }

        return 'sites/'.tenant()->getTenantKey().'/'.trim($folder, '/');
    }

    /**
     * Save an uploaded file in the site's folder. $name (e.g. the article title) becomes the file name.
     */
    public static function store(UploadedFile $file, string $folder, ?string $name = null, bool $optimize = true): StoredFile
    {
        $name = filled($name) ? $name : pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $extension = $file->guessExtension() ?: $file->getClientOriginalExtension();

        return self::storeContents($file->get(), $folder, $name, $file->getMimeType() ?: 'application/octet-stream', $extension, $optimize);
    }

    /**
     * Save file contents (a download, a generated image) the same way as an upload.
     * $optimize = false keeps the original format (favicons).
     */
    public static function storeContents(string $contents, string $folder, string $name, string $mime, ?string $extension = null, bool $optimize = true): StoredFile
    {
        $optimizer = app(ImageOptimizer::class);
        $base = self::directory($folder).'/'.self::fileName($name);

        if ($optimize && $optimizer->canConvert($mime) && ($webp = $optimizer->toWebp($contents, $mime)) !== null) {
            $path = $base.'.webp';
            self::disk()->put($path, $webp['contents']);

            return self::stored(new StoredFile($path, 'image/webp', strlen($webp['contents']), $webp['width'], $webp['height']), $folder, $name);
        }

        $path = $base.'.'.strtolower($extension ?: Str::afterLast($mime, '/'));
        self::disk()->put($path, $contents);
        $size = str_starts_with($mime, 'image/') ? $optimizer->size($contents) : null;

        return self::stored(new StoredFile($path, $mime, strlen($contents), $size['width'] ?? null, $size['height'] ?? null), $folder, $name);
    }

    /**
     * Every file of the current site on the media disk (paths like sites/finance/articles/x.webp).
     *
     * @return list<string>
     */
    public static function allFiles(): array
    {
        $root = rtrim(self::directory(''), '/');

        return array_values(array_filter(
            self::disk()->allFiles($root),
            fn (string $path): bool => ! str_starts_with(basename($path), '.'),
        ));
    }

    /** What a file already on the disk is: type, size and, for images, dimensions. */
    public static function describe(string $path): StoredFile
    {
        $disk = self::disk();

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

            MediaDeleted::dispatch($path);
        }
    }

    /** "Fed Holds Rates Steady!" → "fed-holds-rates-steady-k3x9qa" (unique, readable by search engines). */
    public static function fileName(string $name): string
    {
        $slug = Str::slug(Str::limit($name, 70, '')) ?: 'file';

        return $slug.'-'.Str::lower(Str::random(6));
    }

    protected static function stored(StoredFile $file, string $folder, string $name): StoredFile
    {
        MediaStored::dispatch($file, trim($folder, '/'), $name);

        return $file;
    }
}
