<?php

declare(strict_types=1);

namespace Modules\Media\Repositories\Eloquent;

use Illuminate\Support\Collection;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Media\Models\Media;
use Modules\Media\Repositories\Contracts\MediaRepositoryInterface;

/**
 * @extends BaseRepository<Media>
 */
class MediaRepository extends BaseRepository implements MediaRepositoryInterface
{
    protected string $model = Media::class;

    public function findByPath(string $path): ?Media
    {
        return $this->query()->where('path', $path)->first();
    }

    public function saveForPath(string $path, array $attributes): Media
    {
        return $this->query()->updateOrCreate(['path' => $path], $attributes);
    }

    public function deleteByPath(string $path): void
    {
        $this->query()->where('path', $path)->delete();
    }

    public function movePath(string $from, string $to, array $attributes): void
    {
        if ($from !== $to && $this->query()->where('path', $to)->exists()) {
            $this->deleteByPath($from);

            return;
        }

        $this->query()->where('path', $from)->toBase()->update(['path' => $to, ...$attributes]);
    }

    public function paths(): array
    {
        return $this->query()->pluck('path')->all();
    }

    public function latestImages(?string $search, int $limit): Collection
    {
        $search = filled($search) ? str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], trim($search)) : null;

        return $this->query()
            ->where('mime', 'like', 'image/%')
            ->when(filled($search), fn ($query) => $query->where(fn ($query) => $query
                ->where('title', 'like', "%{$search}%")
                ->orWhere('alt', 'like', "%{$search}%")
                ->orWhere('path', 'like', "%{$search}%")))
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function topFolders(): array
    {
        return $this->query()
            ->whereNotNull('folder')
            ->distinct()
            ->pluck('folder')
            ->map(fn (string $folder): string => explode('/', $folder)[0])
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
