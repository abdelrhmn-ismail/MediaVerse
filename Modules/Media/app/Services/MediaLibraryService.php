<?php

declare(strict_types=1);

namespace Modules\Media\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Models\Tag;
use Modules\Authors\Models\Author;
use Modules\Core\Enums\MediaFolder;
use Modules\Core\Media\StoredFile;
use Modules\Core\Media\ImageSizes;
use Modules\Core\Support\SiteMedia;
use Modules\Media\Models\Media;
use Modules\Media\Repositories\Contracts\MediaRepositoryInterface;
use Modules\Media\Repositories\Contracts\MediaUsageRepositoryInterface;
use Modules\Media\Support\MediaUsage;
use Modules\Seo\Models\SeoMeta;
use Modules\Sites\Services\SiteSettingsService;

/**
 * The current site's media library: every file SiteMedia saved for the site, with its
 * title, alt text, caption and credit, and where it is used.
 *
 * Files get their row automatically (SiteMedia dispatches MediaStored, the RegisterStoredMedia
 * listener calls register()); files saved before the library existed are added by sync().
 */
class MediaLibraryService
{
    /** Site setting values that are not file paths, so never "use" a file. */
    protected const SETTING_GROUPS = ['branding', 'seo', 'schema', 'social', 'contact'];

    public function __construct(
        protected MediaRepositoryInterface $media,
        protected MediaUsageRepositoryInterface $usage,
        protected SiteSettingsService $settings,
    ) {
    }

    /** Add a file SiteMedia has just saved (or refresh its row when the path is known). */
    public function register(StoredFile $file, ?string $folder, ?string $name, ?int $uploadedBy = null): Media
    {
        $existing = $this->media->findByPath($file->path);

        return $this->media->saveForPath($file->path, [
            'disk' => SiteMedia::diskName(),
            'mime' => $file->mime,
            'size' => $file->size,
            'width' => $file->width,
            'height' => $file->height,
            'folder' => filled($folder) ? trim($folder, '/') : $this->folderOf($file->path),
            'title' => $existing?->title ?? $this->title($name, $file->path),
            'uploaded_by' => $existing?->uploaded_by ?? $uploadedBy,
        ]);
    }

    /** Upload a file straight into the library ({site}/library/{Y}/{m}). */
    public function upload(UploadedFile $file): Media
    {
        $stored = SiteMedia::store($file, MediaFolder::Library);

        // The MediaStored listener has created the row; register() again is a no-op safety net
        // (e.g. when events are faked).
        return $this->media->findByPath($stored->path) ?? $this->register($stored, null, null, auth()->id());
    }

    /** Edit the texts of a library item. */
    public function update(Media $media, array $data): Media
    {
        $data = Arr::only($data, ['title', 'alt', 'caption', 'credit']);

        if (array_key_exists('title', $data) && blank($data['title'])) {
            $data['title'] = $this->title(null, $media->path);
        }

        return $this->media->update($media, $data);
    }

    /**
     * Delete the file and its row. Refused while the file is used somewhere, so no page shows
     * a broken image.
     *
     * @throws ValidationException
     */
    public function delete(Media $media): void
    {
        $usages = $this->usages($media->path);

        if ($usages !== []) {
            throw ValidationException::withMessages([
                'media' => __('media.delete.still_used', ['usages' => $this->describeUsages($usages)]),
            ]);
        }

        SiteMedia::delete($media->path); // dispatches MediaDeleted, which removes the row
        $this->media->deleteByPath($media->path);
    }

    /** The row of a file SiteMedia deleted. */
    public function forget(string $path): void
    {
        $this->media->deleteByPath($path);
    }

    public function findByPath(?string $path): ?Media
    {
        return filled($path) ? $this->media->findByPath($path) : null;
    }

    /**
     * Images for the "Choose from library" picker: the newest, or those matching $search.
     *
     * @return Collection<int, Media>
     */
    public function images(?string $search = null): Collection
    {
        return $this->media->latestImages($search, (int) config('media.library.picker_limit', 50));
    }

    /** @return list<string> */
    public function folders(): array
    {
        return $this->media->topFolders();
    }

    /**
     * Everywhere the file is used: articles (featured image or text), pages (text), categories, authors,
     * share images of any item, and the site settings (logo, default share image, ...).
     *
     * @return list<MediaUsage>
     */
    public function usages(string $path): array
    {
        $usages = [];

        foreach ($this->usage->articlesUsing($path) as $article) {
            $label = $article->title.($article->trashed() ? ' (in trash)' : '');
            $field = $article->featured_image === $path ? 'featured_image' : 'body';
            $usages[] = new MediaUsage(MediaUsage::ARTICLE, $article->id, $label, $field);
        }

        foreach ($this->usage->pagesUsing($path) as $page) {
            $usages[] = new MediaUsage(MediaUsage::PAGE, $page->id, $page->title, 'page_body');
        }

        foreach ($this->usage->categoriesUsing($path) as $category) {
            $usages[] = new MediaUsage(MediaUsage::CATEGORY, $category->id, $category->name, 'image');
        }

        foreach ($this->usage->authorsUsing($path) as $author) {
            $usages[] = new MediaUsage(MediaUsage::AUTHOR, $author->id, $author->name, 'avatar');
        }

        foreach ($this->usage->seoUsing($path) as $seo) {
            if (($usage = $this->seoUsage($seo, $path)) !== null) {
                $usages[] = $usage;
            }
        }

        foreach (Arr::dot(Arr::only($this->settings->all(), self::SETTING_GROUPS)) as $key => $value) {
            if ($value === $path) {
                $usages[] = new MediaUsage(MediaUsage::SETTING, null, (string) $key, (string) $key);
            }
        }

        return $usages;
    }

    public function isUsed(string $path): bool
    {
        return $this->usages($path) !== [];
    }

    /**
     * Add the files already on the media disk that have no library row yet (files saved before
     * the library existed). Returns how many were added.
     */
    public function sync(): int
    {
        $known = array_flip($this->media->paths());
        $added = 0;

        foreach (SiteMedia::allFiles() as $path) {
            // srcset copies (x.w480.webp) belong to their original, not to the library.
            if (isset($known[$path]) || ImageSizes::isVariant($path)) {
                continue;
            }

            $this->register(SiteMedia::describe($path), null, null);
            $added++;
        }

        return $added;
    }

    /** @param  list<MediaUsage>  $usages */
    public function describeUsages(array $usages): string
    {
        $names = array_map(fn (MediaUsage $usage): string => \Illuminate\Support\Str::lower($usage->typeLabel()).' "'.$usage->label.'"', $usages);

        return count($names) > 3
            ? implode(', ', array_slice($names, 0, 3)).' '.__('media.delete.and_more', ['count' => count($names) - 3])
            : implode(', ', $names);
    }

    protected function seoUsage(SeoMeta $seo, string $path): ?MediaUsage
    {
        $item = $seo->seoable;
        $field = $seo->og_image === $path ? 'og_image' : 'twitter_image';

        return match (true) {
            $item instanceof Article => new MediaUsage(MediaUsage::ARTICLE, $item->id, $item->title, $field),
            $item instanceof Category => new MediaUsage(MediaUsage::CATEGORY, $item->id, $item->name, $field),
            $item instanceof Tag => new MediaUsage(MediaUsage::TAG, $item->id, $item->name, $field),
            $item instanceof Author => new MediaUsage(MediaUsage::AUTHOR, $item->id, $item->name, $field),
            default => null,
        };
    }

    /** "finance/articles/2026/12/x.webp" (or the old "sites/finance/articles/2026/12/x.webp") → "articles/2026/12" */
    protected function folderOf(string $path): ?string
    {
        $relative = SiteMedia::relativePath($path);
        $folder = $relative !== null ? trim(dirname($relative), '/.') : '';

        return $folder !== '' ? $folder : null;
    }

    /** The given name, or one made from the file name: "fed-holds-rates-k3x9qa.webp" → "Fed holds rates". */
    protected function title(?string $name, string $path): string
    {
        if (filled($name)) {
            return Str::limit(trim($name), 250, '');
        }

        $base = pathinfo($path, PATHINFO_FILENAME);
        $base = preg_replace('/-[a-z0-9]{6}$/', '', $base) ?: $base; // SiteMedia's random part

        return Str::ucfirst(trim(str_replace(['-', '_'], ' ', $base))) ?: basename($path);
    }
}
