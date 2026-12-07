<?php

declare(strict_types=1);

namespace Modules\Seo\Repositories\Contracts;

use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Seo\Models\Redirect;

/**
 * @extends RepositoryInterface<Redirect>
 */
interface RedirectRepositoryInterface extends RepositoryInterface
{
    /** Case-insensitive, like the unique index. */
    public function findByPath(string $fromPath, ?int $exceptId = null): ?Redirect;

    /** The redirect's target path, or null when no redirect starts at the path (used to follow chains). */
    public function targetOf(string $fromPath): ?string;

    /** Creates the redirect, or replaces the one that already starts at the same path. */
    public function saveFromPath(string $fromPath, array $attributes): Redirect;

    public function recordHit(Redirect $redirect): void;

    /**
     * Redirects pointing to $oldTarget (and, with $withChildren, to a path below it: "$oldTarget/...")
     * point to $newTarget instead. Returns how many changed.
     */
    public function retarget(string $oldTarget, string $newTarget, bool $withChildren): int;

    public function deleteFromPath(string $fromPath): void;

    /** Removes redirects whose target is their own path. */
    public function deleteSelfRedirects(): int;

    public function countAll(): int;
}
