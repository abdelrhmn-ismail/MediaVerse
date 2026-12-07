<?php

declare(strict_types=1);

namespace Modules\Seo\Repositories\Eloquent;

use Illuminate\Support\Facades\DB;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Seo\Models\Redirect;
use Modules\Seo\Repositories\Contracts\RedirectRepositoryInterface;

/**
 * @extends BaseRepository<Redirect>
 */
class RedirectRepository extends BaseRepository implements RedirectRepositoryInterface
{
    protected string $model = Redirect::class;

    public function findByPath(string $fromPath, ?int $exceptId = null): ?Redirect
    {
        return $this->query()
            ->where('from_path', $fromPath)
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->first();
    }

    public function targetOf(string $fromPath): ?string
    {
        return $this->query()->where('from_path', $fromPath)->value('to_path');
    }

    public function saveFromPath(string $fromPath, array $attributes): Redirect
    {
        return $this->query()->updateOrCreate(['from_path' => $fromPath], $attributes);
    }

    public function recordHit(Redirect $redirect): void
    {
        $this->query()->whereKey($redirect->getKey())->update([
            'hits' => DB::raw('hits + 1'),
            'last_hit_at' => now(),
        ]);
    }

    public function retarget(string $oldTarget, string $newTarget, bool $withChildren): int
    {
        $changed = $this->query()->where('to_path', $oldTarget)->update(['to_path' => $newTarget]);

        if (! $withChildren) {
            return $changed;
        }

        $below = $this->query()
            ->where('to_path', 'like', addcslashes($oldTarget, '\\%_').'/%')
            ->get(['id', 'to_path']);

        foreach ($below as $redirect) {
            $this->query()->whereKey($redirect->id)->update(['to_path' => $newTarget.substr((string) $redirect->to_path, strlen($oldTarget))]);
            $changed++;
        }

        return $changed;
    }

    public function deleteFromPath(string $fromPath): void
    {
        $this->query()->where('from_path', $fromPath)->delete();
    }

    public function deleteSelfRedirects(): int
    {
        return $this->query()->whereColumn('from_path', 'to_path')->delete();
    }

    public function countAll(): int
    {
        return $this->query()->count();
    }
}
