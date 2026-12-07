<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Seo\Jobs\SubmitToIndexNow;
use Modules\Seo\Models\IndexNowSubmission;
use Modules\Seo\Repositories\Contracts\IndexNowSubmissionRepositoryInterface;
use Modules\Seo\Repositories\Contracts\SeoMetaRepositoryInterface;
use Modules\Sites\Services\SiteSettingsService;

/**
 * IndexNow (https://www.indexnow.org): tells Bing, Yandex and the other IndexNow engines
 * right away when an article is published, changed, moved or removed.
 *
 * Each site has its own key (settings group "indexnow"), served at /{key}.txt so the
 * engines can check the site owns the URLs. Pings run on the queue and are logged.
 * Nothing is sent when the site is not live, when indexing is off in the SEO settings,
 * or when IndexNow is switched off on the Indexing page.
 */
class IndexNowService
{
    public function __construct(
        protected SiteSettingsService $settings,
        protected IndexNowSubmissionRepositoryInterface $submissions,
        protected ArticleRepositoryInterface $articles,
        protected CategoryRepositoryInterface $categories,
        protected SeoMetaRepositoryInterface $seo,
    ) {
    }

    /** The site's key, created the first time it is needed. */
    public function key(): string
    {
        $key = (string) $this->settings->get('indexnow.key', '');

        if (! self::isWellFormedKey($key)) {
            $key = bin2hex(random_bytes(16));
            $this->settings->save(['indexnow' => ['key' => $key]]);
        }

        return $key;
    }

    /** True when $candidate is this site's key (the /{key}.txt route). Never creates a key. */
    public function isKey(string $candidate): bool
    {
        $key = (string) $this->settings->get('indexnow.key', '');

        return self::isWellFormedKey($key) && hash_equals($key, $candidate);
    }

    public function keyUrl(): ?string
    {
        return tenant()?->url($this->key().'.txt');
    }

    public function isEnabled(): bool
    {
        return (bool) tenant()?->isActive()
            && (bool) $this->settings->get('seo.index', true)
            && (bool) $this->settings->get('indexing.indexnow_enabled', false);
    }

    /**
     * After an article was saved. $oldUrl is its URL before the save when it was live then.
     * Sends the live URL (unless the article is noindex), and the old URL when it moved or
     * went offline, so the engines see the redirect or the 404.
     */
    public function articleSaved(Article $article, ?string $oldUrl = null): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        $paths = [];
        $newUrl = $article->isLive() ? $article->url() : null;

        if ($newUrl !== null && $this->seo->findFor($article)?->robots_index !== false) {
            $paths[] = $newUrl;
        }

        if ($oldUrl !== null && $oldUrl !== $newUrl) {
            $paths[] = $oldUrl;
        }

        $this->queue($paths);
    }

    /**
     * "Submit sitemap URLs now": the home page, every category and the newest articles.
     * Returns how many URLs were queued (0 when IndexNow is off).
     */
    public function submitSitemapUrls(): int
    {
        if (! $this->isEnabled()) {
            return 0;
        }

        $max = (int) config('seo.indexnow.max_urls', 10000);
        $paths = ['/'];

        foreach ($this->categories->allActive() as $category) {
            /** @var Category $category */
            $paths[] = $category->url();
        }

        foreach ($this->articles->forSitemap(0, max(0, $max - count($paths))) as $article) {
            /** @var Article $article */
            $paths[] = $article->url();
        }

        $paths = array_slice(array_values(array_unique($paths)), 0, $max);
        $this->queue($paths);

        return count($paths);
    }

    /**
     * Sends absolute URLs to IndexNow and logs the answer. Called by the SubmitToIndexNow job.
     *
     * @param  list<string>  $urls
     */
    public function submit(array $urls): ?IndexNowSubmission
    {
        $host = tenant()?->primaryDomain();

        if ($urls === [] || $host === null || ! $this->isEnabled()) {
            return null;
        }

        $key = $this->key();
        $status = null;
        $error = null;

        try {
            $response = Http::timeout(15)->acceptJson()->asJson()->post((string) config('seo.indexnow.endpoint'), [
                'host' => $host,
                'key' => $key,
                'keyLocation' => $this->keyUrl(),
                'urlList' => array_values($urls),
            ]);

            $status = $response->status();
            $error = $response->successful() ? null : Str::limit(trim($response->body()) ?: (string) $response->reason(), 495, '');
        } catch (ConnectionException $e) {
            $error = Str::limit($e->getMessage(), 495, '');
        }

        /** @var IndexNowSubmission */
        return $this->submissions->create([
            'url_count' => count($urls),
            'first_url' => Str::limit((string) $urls[0], 495, ''),
            'status_code' => $status,
            'error' => $error,
        ]);
    }

    /** @return Collection<int, IndexNowSubmission> */
    public function recentSubmissions(int $limit = 10): Collection
    {
        return $this->submissions->latest($limit);
    }

    public function lastSubmission(): ?IndexNowSubmission
    {
        return $this->submissions->last();
    }

    /** Deletes, on every site, ping logs older than $days days. Returns how many. */
    public function pruneSites(int $days): int
    {
        $deleted = 0;

        tenancy()->runForMultiple(null, function () use ($days, &$deleted): void {
            $deleted += $this->submissions->pruneBefore(now()->subDays($days));
        });

        return $deleted;
    }

    /** @param  list<string>  $paths  paths on the current site */
    protected function queue(array $paths): void
    {
        $urls = array_values(array_filter(array_map(fn (string $path) => tenant()?->url($path), $paths)));

        if ($urls !== []) {
            SubmitToIndexNow::dispatch($urls);
        }
    }

    protected static function isWellFormedKey(string $key): bool
    {
        return preg_match('/^[a-f0-9]{32}$/', $key) === 1;
    }
}
