<?php

declare(strict_types=1);

namespace Modules\Media\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Enums\MediaFolder;
use Modules\Core\Support\ContentCache;
use Modules\Core\Support\SiteMedia;
use Modules\Media\Repositories\Contracts\MediaReferenceRepositoryInterface;
use Modules\Media\Repositories\Contracts\MediaRepositoryInterface;
use Modules\Media\Support\MediaMoveReport;
use Modules\Sites\Services\SiteSettingsService;
use RuntimeException;
use Throwable;

/**
 * Moves the current site's files from the local "public" disk to Cloudflare R2 (media:move-to-r2),
 * into the phase 13 layout, and rewrites every stored path: site settings (logos, favicon, default
 * share image), articles (featured image and images in the text), pages, categories, authors,
 * share images and media library rows.
 *
 * - Old layout sites/{id}/{folder}/... becomes {id}/{folder}/...; articles and library files get
 *   /YYYY/MM (from the old path, or the file's date). Old "demo" covers go to articles, old
 *   "videos" and any unknown folder to the library. File names stay the same.
 * - Safe to run again: files already on R2 are not copied twice, paths already moved are left alone.
 * - Local files are kept (delete storage/app/public/sites by hand once the sites look right).
 * - Dry run: counts what would happen, writes nothing.
 */
class MediaMoveService
{
    public const FROM_DISK = 'public';

    public const TO_DISK = 'r2';

    public function __construct(
        protected MediaReferenceRepositoryInterface $references,
        protected MediaRepositoryInterface $media,
        protected SiteSettingsService $settings,
    ) {
    }

    public function moveCurrentSite(bool $dryRun, string $fromDisk = self::FROM_DISK, string $toDisk = self::TO_DISK): MediaMoveReport
    {
        $from = Storage::disk($fromDisk);
        $to = Storage::disk($toDisk);
        $report = new MediaMoveReport(SiteMedia::siteRoot(), $dryRun);

        $onTarget = []; // old path => new path, for every file that is (or would be) on the target disk
        $taken = [];    // new path => old path, to catch two different old files that would get the same name
        $available = []; // new path => whether the file is (or would be) on the target disk

        foreach ($this->sitePaths($from) as $old) {
            $new = $this->newPath($old, $from);

            // An old path and its already moved copy (a second run) share the new path: that is fine.
            if ($old !== $new) {
                if (isset($taken[$new])) {
                    $report->failed[] = "{$old} (same new path as {$taken[$new]})";

                    continue;
                }

                $taken[$new] = $old;
            }

            // Each target file is copied (and counted) once, even when old and moved paths both point to it.
            if (! ($available[$new] ?? false)) {
                $available[$new] = $this->copy($old, $new, $from, $to, $report);
            }

            if ($available[$new]) {
                $onTarget[$old] = $new;
            }
        }

        $moved = array_filter($onTarget, fn (string $new, string $old): bool => $new !== $old, ARRAY_FILTER_USE_BOTH);

        $this->rewriteLibrary($onTarget, $toDisk, $report);
        $this->rewriteSettings($moved, $report);
        $this->rewriteArticles($moved, $to, $report);
        $this->rewritePages($moved, $to, $report);
        $this->rewriteColumns($moved, $report);

        if (! $dryRun && $report->totalUpdated() > 0) {
            ContentCache::flush(); // cached home sections, feeds, ... hold the old paths
        }

        return $report;
    }

    /**
     * Where a file goes in the new layout:
     * "sites/finance/articles/content/2026/12/x.webp" → "finance/articles/2026/12/x.webp",
     * "sites/finance/branding/logo.png" → "finance/branding/logo.png",
     * "sites/finance/demo/cover.webp" → "finance/articles/{Y}/{m}/cover.webp".
     * A path already in the new layout stays the same.
     */
    public function newPath(string $old, Filesystem $from): string
    {
        $segments = explode('/', (string) SiteMedia::relativePath($old));
        $file = array_pop($segments);
        $folder = $this->folderFor($segments[0] ?? '');
        $path = SiteMedia::siteRoot().'/'.$folder->value;

        if ($folder->byMonth()) {
            $path .= '/'.($this->monthIn($segments) ?? $this->monthOf($old, $from));
        }

        return $path.'/'.$file;
    }

    /**
     * Every path of the site to move: files on the source disk (both layouts) and every path the
     * site's database stores (so a file that is only referenced is reported when it is missing).
     *
     * @return list<string>
     */
    protected function sitePaths(Filesystem $from): array
    {
        $paths = SiteMedia::allFiles($from);

        foreach (Arr::dot($this->settingGroups()) as $value) {
            $paths[] = $value;
        }

        foreach ($this->references->articlesWithMedia() as $article) {
            $paths[] = $article->featured_image;
            array_push($paths, ...SiteMedia::pathsIn($article->body));
        }

        foreach ($this->references->pagesWithText() as $page) {
            array_push($paths, ...SiteMedia::pathsIn($page->body));
        }

        foreach ($this->references->categoriesWithImage() as $category) {
            $paths[] = $category->image;
        }

        foreach ($this->references->authorsWithAvatar() as $author) {
            $paths[] = $author->avatar;
        }

        foreach ($this->references->seoWithImages() as $seo) {
            array_push($paths, $seo->og_image, $seo->twitter_image);
        }

        array_push($paths, ...$this->media->paths());

        return array_values(array_unique(array_filter($paths, fn (mixed $path): bool => is_string($path) && SiteMedia::ownsPath($path))));
    }

    /** Copy one file to the target disk (counted only in a dry run). False when it is not there afterwards. */
    protected function copy(string $old, string $new, Filesystem $from, Filesystem $to, MediaMoveReport $report): bool
    {
        if ($to->exists($new)) {
            $report->alreadyThere++;

            return true;
        }

        if (! $from->exists($old)) {
            $report->missing[] = $old;

            return false;
        }

        if ($report->dryRun) {
            $report->copied++;

            return true;
        }

        $stream = $from->readStream($old);

        if (! is_resource($stream)) {
            $report->failed[] = $old;

            return false;
        }

        try {
            SiteMedia::putStream($new, $stream, $this->mimeOf($old, $from), $to);
            $report->copied++;

            return true;
        } catch (RuntimeException) {
            $report->failed[] = $old;

            return false;
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    /** @param  array<string, string>  $moved  old path => new path */
    protected function rewriteSettings(array $moved, MediaMoveReport $report): void
    {
        $changed = [];

        foreach ($this->settingGroups() as $group => $values) {
            $count = 0;

            array_walk_recursive($values, function (mixed &$value) use ($moved, &$count): void {
                if (is_string($value) && isset($moved[$value])) {
                    $value = $moved[$value];
                    $count++;
                }
            });

            if ($count > 0) {
                $changed[$group] = $values;
                $report->countUpdate('settings', $count);
            }
        }

        if ($changed !== [] && ! $report->dryRun) {
            $this->settings->save($changed, releaseFiles: false); // the old paths are not "replaced" files
        }
    }

    /** @param  array<string, string>  $moved */
    protected function rewriteArticles(array $moved, Filesystem $to, MediaMoveReport $report): void
    {
        if ($moved === []) {
            return;
        }

        foreach ($this->references->articlesWithMedia() as $article) {
            $values = [];

            if (is_string($article->featured_image) && isset($moved[$article->featured_image])) {
                $values['featured_image'] = $moved[$article->featured_image];
            }

            if (is_string($article->body) && ($body = $this->rewriteHtml($article->body, $moved, $to)) !== $article->body) {
                $values['body'] = $body;
            }

            if ($values !== []) {
                $report->countUpdate('articles');

                if (! $report->dryRun) {
                    $this->references->updateArticle((int) $article->id, $values);
                }
            }
        }
    }

    /** @param  array<string, string>  $moved */
    protected function rewritePages(array $moved, Filesystem $to, MediaMoveReport $report): void
    {
        if ($moved === []) {
            return;
        }

        foreach ($this->references->pagesWithText() as $page) {
            if (is_string($page->body) && ($body = $this->rewriteHtml($page->body, $moved, $to)) !== $page->body) {
                $report->countUpdate('pages');

                if (! $report->dryRun) {
                    $this->references->updatePage((int) $page->id, ['body' => $body]);
                }
            }
        }
    }

    /**
     * Category images, author photos and share images: one path per column.
     *
     * @param  array<string, string>  $moved
     */
    protected function rewriteColumns(array $moved, MediaMoveReport $report): void
    {
        if ($moved === []) {
            return;
        }

        foreach ($this->references->categoriesWithImage() as $category) {
            if (isset($moved[$category->image])) {
                $report->countUpdate('categories');

                if (! $report->dryRun) {
                    $this->references->updateCategory((int) $category->id, ['image' => $moved[$category->image]]);
                }
            }
        }

        foreach ($this->references->authorsWithAvatar() as $author) {
            if (isset($moved[$author->avatar])) {
                $report->countUpdate('authors');

                if (! $report->dryRun) {
                    $this->references->updateAuthor((int) $author->id, ['avatar' => $moved[$author->avatar]]);
                }
            }
        }

        foreach ($this->references->seoWithImages() as $seo) {
            $values = array_filter([
                'og_image' => is_string($seo->og_image) ? ($moved[$seo->og_image] ?? null) : null,
                'twitter_image' => is_string($seo->twitter_image) ? ($moved[$seo->twitter_image] ?? null) : null,
            ]);

            if ($values !== []) {
                $report->countUpdate('seo');

                if (! $report->dryRun) {
                    $this->references->updateSeo((int) $seo->id, $values);
                }
            }
        }
    }

    /**
     * Library rows follow their file: new path, new disk and folder.
     *
     * @param  array<string, string>  $onTarget  old path => new path
     */
    protected function rewriteLibrary(array $onTarget, string $toDisk, MediaMoveReport $report): void
    {
        foreach ($onTarget as $old => $new) {
            $row = $this->media->findByPath($old);

            if ($row === null || ($old === $new && $row->disk === $toDisk)) {
                continue;
            }

            $report->countUpdate('library');

            if (! $report->dryRun) {
                $this->media->movePath($old, $new, [
                    'disk' => $toDisk,
                    'folder' => trim(dirname((string) SiteMedia::relativePath($new)), '/.') ?: null,
                ]);
            }
        }
    }

    /**
     * Images in editor text: the editor keeps the path in data-id and the URL in src. The URL of a
     * moved file becomes its new public URL, then every other mention of the old path the new path.
     *
     * @param  array<string, string>  $moved
     */
    protected function rewriteHtml(string $html, array $moved, Filesystem $to): string
    {
        foreach (SiteMedia::pathsIn($html) as $old) {
            if (! isset($moved[$old])) {
                continue;
            }

            $new = $moved[$old];
            $url = (string) $to->url($new);
            $html = preg_replace_callback(
                '~(\s(?:src|href)=)(["\'])[^"\']*?'.preg_quote($old, '~').'\2~',
                fn (array $match): string => $match[1].$match[2].$url.$match[2],
                $html,
            ) ?? $html;
            $html = str_replace($old, $new, $html);
        }

        return $html;
    }

    /** @return array<string, array<mixed>> the saved setting groups (only arrays) */
    protected function settingGroups(): array
    {
        return array_filter(Arr::only($this->settings->all(), SiteSettingsService::GROUPS), 'is_array');
    }

    protected function folderFor(string $name): MediaFolder
    {
        $folder = MediaFolder::tryFrom($name);

        return match (true) {
            $folder !== null && $folder !== MediaFolder::Platform => $folder,
            $name === 'demo' => MediaFolder::Articles, // demo covers were article images
            default => MediaFolder::Library,           // old "videos" folder and anything unknown
        };
    }

    /** "2026/12" when the old path already has a year/month, else null. @param  list<string>  $segments */
    protected function monthIn(array $segments): ?string
    {
        for ($i = 0; $i < count($segments) - 1; $i++) {
            if (preg_match('/^\d{4}$/', $segments[$i]) === 1 && preg_match('/^(0[1-9]|1[0-2])$/', $segments[$i + 1]) === 1) {
                return $segments[$i].'/'.$segments[$i + 1];
            }
        }

        return null;
    }

    /** Year/month of the file's date (the same on every run), or of today when it cannot be read. */
    protected function monthOf(string $path, Filesystem $from): string
    {
        try {
            $time = $from->exists($path) ? $from->lastModified($path) : null;
        } catch (Throwable) {
            $time = null;
        }

        return date('Y/m', $time ?: now()->getTimestamp());
    }

    protected function mimeOf(string $path, Filesystem $from): string
    {
        try {
            $mime = (string) $from->mimeType($path);
        } catch (Throwable) {
            $mime = '';
        }

        return $mime !== '' ? $mime : 'application/octet-stream';
    }
}
