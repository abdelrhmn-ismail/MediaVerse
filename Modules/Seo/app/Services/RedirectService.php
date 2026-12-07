<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use Illuminate\Validation\ValidationException;
use Modules\Seo\Enums\RedirectType;
use Modules\Seo\Models\Redirect;
use Modules\Seo\Repositories\Contracts\NotFoundLogRepositoryInterface;
use Modules\Seo\Repositories\Contracts\RedirectRepositoryInterface;

/**
 * Redirects of the current site.
 *
 * - Served only for URLs that do not exist (see HandleMissingPages), so a live page always wins
 *   and normal pages cost nothing extra.
 * - Created automatically (301) when an article's or a category's URL changes.
 * - No chains: redirects that pointed to a URL that moves are pointed to the new URL.
 * - No loops: a redirect never points to its own path, and a new redirect that would lead
 *   back to where it starts is refused.
 */
class RedirectService
{
    /** Longest chain followed when looking for loops. */
    public const MAX_HOPS = 10;

    public function __construct(
        protected RedirectRepositoryInterface $redirects,
        protected NotFoundLogRepositoryInterface $notFound,
    ) {
    }

    /** The redirect for a requested path, if any. */
    public function forPath(string $path): ?Redirect
    {
        $path = self::normalizePath($path);

        return mb_strlen($path) > 255 ? null : $this->redirects->findByPath($path);
    }

    public function recordHit(Redirect $redirect): void
    {
        $this->redirects->recordHit($redirect);
    }

    /** Where to send the visitor; the query string of the request is kept (utm tags, page numbers). */
    public function targetUrl(Redirect $redirect, ?string $queryString = null): string
    {
        $target = (string) $redirect->to_path;

        if (filled($queryString) && ! str_contains($target, '?')) {
            $target .= '?'.$queryString;
        }

        return $target;
    }

    /**
     * A redirect added by an admin (or from the 404 monitor).
     *
     * @param  array{from_path?: string, to_path?: ?string, status_code?: int|string|RedirectType}  $data
     */
    public function create(array $data): Redirect
    {
        $attributes = $this->validated($data);

        $redirect = $this->redirects->create($attributes + ['is_automatic' => false]);
        $this->afterSave($redirect);

        return $redirect;
    }

    /** @param  array{from_path?: string, to_path?: ?string, status_code?: int|string|RedirectType}  $data */
    public function update(Redirect $redirect, array $data): Redirect
    {
        $attributes = $this->validated($data + [
            'from_path' => $redirect->from_path,
            'to_path' => $redirect->to_path,
            'status_code' => $redirect->status_code,
        ], $redirect);

        $redirect = $this->redirects->update($redirect, $attributes + ['is_automatic' => false]);
        $this->afterSave($redirect);

        return $redirect;
    }

    public function delete(Redirect $redirect): void
    {
        $this->redirects->delete($redirect);
    }

    /**
     * A live URL moved (article slug or category changed): a 301 from the old URL to the new one.
     * Older redirects to the old URL (or to URLs below it) now go straight to the new one.
     */
    public function moved(string $oldUrl, string $newUrl): void
    {
        $from = self::normalizePath($oldUrl);
        $to = self::normalizePath($newUrl);

        if (self::same($from, $to) || $from === '/' || mb_strlen($from) > 255 || mb_strlen($to) > 255) {
            return;
        }

        $this->redirects->retarget($from, $to, withChildren: true);
        // The new URL is live now: nothing may redirect away from it (that would loop).
        $this->redirects->deleteFromPath($to);
        $this->redirects->saveFromPath($from, ['to_path' => $to, 'status_code' => RedirectType::Permanent, 'is_automatic' => true]);
        $this->redirects->deleteSelfRedirects();
        $this->notFound->deleteByPath($from);
    }

    public function count(): int
    {
        return $this->redirects->countAll();
    }

    /**
     * "/Old-Post/?utm=x" and "https://site.com/old-post" both become "/Old-Post" / "/old-post":
     * leading slash, no trailing slash, no query string or fragment, URL-decoded.
     */
    public static function normalizePath(string $path): string
    {
        $path = trim($path);

        if (preg_match('#^[a-z][a-z0-9+.\-]*://#i', $path) === 1) {
            $path = (string) parse_url($path, PHP_URL_PATH);
        }

        $path = preg_replace('/[?#].*$/s', '', $path) ?? '';

        return '/'.trim(rawurldecode($path), '/ ');
    }

    /**
     * A target is a path on the site ("/new-page", query string kept) or a full URL on another site.
     * A full URL on one of this site's own domains is stored as a path.
     */
    public static function normalizeTarget(?string $target): ?string
    {
        $target = trim((string) $target);

        if ($target === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $target) === 1) {
            $host = strtolower((string) parse_url($target, PHP_URL_HOST));
            $ownDomains = tenant()?->domains?->pluck('domain')->map(fn ($domain) => strtolower((string) $domain))->all() ?? [];

            if (! in_array($host, $ownDomains, true)) {
                return $target;
            }

            $query = parse_url($target, PHP_URL_QUERY);
            $target = (string) parse_url($target, PHP_URL_PATH).($query ? '?'.$query : '');
        }

        [$path, $query] = array_pad(explode('?', $target, 2), 2, null);

        return self::normalizePath((string) $path).($query !== null && $query !== '' ? '?'.$query : '');
    }

    /**
     * @return array{from_path: string, to_path: ?string, status_code: RedirectType}
     */
    protected function validated(array $data, ?Redirect $existing = null): array
    {
        $type = $data['status_code'] ?? RedirectType::Permanent;
        $type = $type instanceof RedirectType ? $type : RedirectType::tryFrom((int) $type);

        if ($type === null) {
            throw ValidationException::withMessages(['status_code' => 'Pick 301, 302 or 410.']);
        }

        $from = self::normalizePath((string) ($data['from_path'] ?? ''));
        $to = $type->hasTarget() ? self::normalizeTarget($data['to_path'] ?? null) : null;

        if ($from === '/') {
            throw ValidationException::withMessages(['from_path' => 'Enter the old path, e.g. /old-article. The home page cannot be redirected.']);
        }

        if (mb_strlen($from) > 255 || mb_strlen((string) $to) > 255) {
            throw ValidationException::withMessages(['from_path' => 'Paths can be up to 255 characters long.']);
        }

        if ($this->redirects->findByPath($from, $existing?->id) !== null) {
            throw ValidationException::withMessages(['from_path' => "{$from} already has a redirect. Edit that one instead."]);
        }

        if ($type->hasTarget() && $to === null) {
            throw ValidationException::withMessages(['to_path' => 'Enter where the old path should go.']);
        }

        if ($to !== null && str_starts_with($to, '/')) {
            $to = $this->finalTarget($to, $from);
        }

        return ['from_path' => $from, 'to_path' => $to, 'status_code' => $type];
    }

    /**
     * Follows existing redirects from $to so the new one points straight to the end of the chain.
     * Refuses a redirect that would come back to where it starts.
     */
    protected function finalTarget(string $to, string $from): string
    {
        $current = $to;

        for ($hop = 0; $hop <= self::MAX_HOPS; $hop++) {
            $path = self::normalizePath($current);

            if (self::same($path, $from)) {
                throw ValidationException::withMessages(['to_path' => $hop === 0
                    ? 'A redirect cannot point to its own path.'
                    : 'This would create a redirect loop: the target already redirects back to '.$from.'.']);
            }

            $next = $this->redirects->targetOf($path);

            if ($next === null || ! str_starts_with($next, '/')) {
                return $next ?? $current;
            }

            $current = $next;
        }

        throw ValidationException::withMessages(['to_path' => 'The target redirects too many times. Point to the final page.']);
    }

    protected function afterSave(Redirect $redirect): void
    {
        if ($redirect->to_path !== null) {
            // Older redirects to this path go straight to the new target (no chains).
            $this->redirects->retarget($redirect->from_path, $redirect->to_path, withChildren: false);
            $this->redirects->deleteSelfRedirects();
        }

        // The path is handled now: it leaves the 404 monitor.
        $this->notFound->deleteByPath($redirect->from_path);
    }

    protected static function same(string $a, string $b): bool
    {
        return mb_strtolower($a) === mb_strtolower($b);
    }
}
