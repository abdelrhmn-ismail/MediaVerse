<?php

declare(strict_types=1);

namespace Modules\Articles\Services;

use Modules\Core\Media\RichContent;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Admins\Repositories\Contracts\AdminUserRepositoryInterface;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Core\Support\SiteMedia;
use Modules\Core\Support\Slugger;
use Modules\Seo\Services\IndexNowService;
use Modules\Seo\Services\RedirectService;
use Modules\Seo\Services\SeoService;

/**
 * Writing and publishing articles.
 *
 * Status rules:
 * - Published: goes live now (published_at = now if empty). A future date turns it into Scheduled.
 * - Scheduled: needs a future published_at; articles:publish-scheduled publishes it when the time comes.
 * - Draft / Pending review / Archived: not on the site.
 * - Published or scheduled with a featured image: the image needs alt text.
 *
 * When a live article's URL changes, the old URL gets a 301 (RedirectService); live changes
 * are sent to IndexNow (IndexNowService).
 *
 * Review rules (writers): a writer may only save their own articles as Draft or Pending review, and
 * cannot change an article once it is scheduled or live. Editors and super admins publish.
 * $adminUserId null means the system (commands, demo content): no review rules.
 */
class ArticleService
{
    /** Average adult reading speed used for the reading time. */
    public const WORDS_PER_MINUTE = 230;

    /** @var array<int, bool> who may publish, looked up once per request */
    protected array $publishers = [];

    public function __construct(
        protected ArticleRepositoryInterface $articles,
        protected SeoService $seo,
        protected AdminUserRepositoryInterface $users,
        protected RedirectService $redirects,
        protected IndexNowService $indexNow,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data  form data; may contain "tags" (ids) and "seo"
     */
    public function create(array $data, ?int $adminUserId = null): Article
    {
        $data['status'] ??= ArticleStatus::Draft;
        $this->guardReview($data, null, $adminUserId);
        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: $data['title']);
        $data['created_by'] = $adminUserId;
        $data['updated_by'] = $adminUserId;
        $data = $this->prepare($data);
        $this->assertImageAlt($data);

        /** @var Article $article */
        $article = $this->articles->create(Arr::except($data, ['tags', 'seo']));

        $this->articles->syncTags($article, $this->tagIds($data['tags'] ?? []));
        $this->seo->saveFor($article, $data['seo'] ?? null);
        $this->indexNow->articleSaved($article);

        return $article;
    }

    public function update(Article $article, array $data, ?int $adminUserId = null): Article
    {
        $this->guardReview($data, $article, $adminUserId);

        if (array_key_exists('slug', $data) || array_key_exists('title', $data)) {
            $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: ($data['title'] ?? $article->title), $article->id);
        }

        $data['updated_by'] = $adminUserId;
        $data = $this->prepare($data, $article);
        $this->assertImageAlt($data, $article);

        $oldUrl = $article->isLive() ? $article->url() : null;
        $mediaBefore = $this->mediaOf($article);

        /** @var Article $article */
        $article = $this->articles->update($article, Arr::except($data, ['tags', 'seo']));

        if ($article->wasChanged('category_id')) {
            $article->unsetRelation('category');
        }

        if (array_key_exists('tags', $data)) {
            $this->articles->syncTags($article, $this->tagIds($data['tags']));
        }

        $this->seo->saveFor($article, $data['seo'] ?? null);

        // A replaced featured image or an image taken out of the text is deleted when nothing else uses it.
        SiteMedia::release(...array_diff($mediaBefore, $this->mediaOf($article)));

        if ($oldUrl !== null) {
            $this->redirects->moved($oldUrl, $article->url());
        }

        $this->indexNow->articleSaved($article, $oldUrl);

        return $article;
    }

    public function publish(Article $article, ?int $adminUserId = null): Article
    {
        return $this->update($article, ['status' => ArticleStatus::Published], $adminUserId);
    }

    /** A writer hands the article to the editors. */
    public function submitForReview(Article $article, ?int $adminUserId = null): Article
    {
        return $this->update($article, ['status' => ArticleStatus::Pending], $adminUserId);
    }

    /** Editors and super admins publish, schedule and change live articles. */
    public function canPublish(?int $adminUserId): bool
    {
        if ($adminUserId === null) {
            return true;
        }

        return $this->publishers[$adminUserId] ??= (bool) $this->users->find($adminUserId)?->canPublish();
    }

    /** Whether this admin may open and change the article. */
    public function canEdit(Article $article, ?int $adminUserId): bool
    {
        if ($this->canPublish($adminUserId)) {
            return true;
        }

        return $adminUserId !== null && (int) $article->created_by === $adminUserId && in_array($article->status, ArticleStatus::forWriters(), true);
    }

    public function unpublish(Article $article, ?int $adminUserId = null): Article
    {
        return $this->update($article, ['status' => ArticleStatus::Draft], $adminUserId);
    }

    public function archive(Article $article, ?int $adminUserId = null): Article
    {
        return $this->update($article, ['status' => ArticleStatus::Archived], $adminUserId);
    }

    /**
     * Publish scheduled articles whose time has come. Returns how many were published.
     */
    public function publishDueScheduled(): int
    {
        $due = $this->articles->dueScheduled();

        foreach ($due as $article) {
            $this->articles->update($article, ['status' => ArticleStatus::Published]);
            $this->indexNow->articleSaved($article);
        }

        return $due->count();
    }

    /** Called for every recorded page view of an article (Analytics module). */
    public function recordView(int $articleId): void
    {
        $this->articles->incrementViews($articleId);
    }

    /** Moves the article to the trash (soft delete). */
    public function delete(Article $article): void
    {
        $this->articles->delete($article);
    }

    public function restore(Article $article): void
    {
        $this->articles->restore($article);
    }

    /** Deletes the article for good, and its images when nothing else uses them. */
    public function forceDelete(Article $article): void
    {
        $media = [...$this->mediaOf($article), ...$this->seo->imagesFor($article)];

        $this->articles->forceDelete($article);

        SiteMedia::release(...$media);
    }

    /**
     * The site's media files an article uses: featured image and images in the text.
     *
     * @return list<string>
     */
    protected function mediaOf(Article $article): array
    {
        return array_values(array_filter([$article->featured_image, ...SiteMedia::pathsIn($article->body)], 'filled'));
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    protected function guardReview(array $data, ?Article $article, ?int $adminUserId): void
    {
        if ($this->canPublish($adminUserId)) {
            return;
        }

        if ($article !== null && ! $this->canEdit($article, $adminUserId)) {
            throw ValidationException::withMessages([
                'status' => __('articles.errors.only_editor_can_change_article'),
            ]);
        }

        $status = $data['status'] ?? null;
        $status = $status === null || $status instanceof ArticleStatus ? $status : ArticleStatus::from($status);

        if ($status !== null && ! in_array($status, ArticleStatus::forWriters(), true)) {
            throw ValidationException::withMessages([
                'status' => __('articles.errors.only_editors_can_publish_schedule_submit'),
            ]);
        }
    }

    public function uniqueSlug(string $text, ?int $exceptId = null): string
    {
        return Slugger::unique($text, fn (string $slug) => $this->articles->slugExists($slug, $exceptId));
    }

    /**
     * Word count + reading time for a body (HTML or rich editor JSON).
     *
     * @return array{word_count: int, reading_time: int}
     */
    public function readingStats(mixed $body): array
    {
        $html = is_array($body) ? RichContent::toHtml($body) : (string) $body;
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($html)) ?? '');
        $words = $text === '' ? 0 : count(preg_split('/\s+/', $text) ?: []);

        return [
            'word_count' => $words,
            'reading_time' => $words === 0 ? 0 : max(1, (int) ceil($words / self::WORDS_PER_MINUTE)),
        ];
    }

    /**
     * Apply status rules and computed fields.
     */
    protected function prepare(array $data, ?Article $article = null): array
    {
        if (array_key_exists('body', $data)) {
            $data = array_merge($data, $this->readingStats($data['body']));
        }

        if (! array_key_exists('status', $data) && ! array_key_exists('published_at', $data)) {
            return $data;
        }

        $status = $data['status'] ?? $article?->status ?? ArticleStatus::Draft;
        $status = $status instanceof ArticleStatus ? $status : ArticleStatus::from($status);

        $publishedAt = array_key_exists('published_at', $data) ? $data['published_at'] : $article?->published_at;
        $publishedAt = blank($publishedAt) ? null : Carbon::parse($publishedAt);

        if ($status === ArticleStatus::Published) {
            $publishedAt ??= now();

            if ($publishedAt->isFuture()) {
                $status = ArticleStatus::Scheduled;
            }
        }

        if ($status === ArticleStatus::Scheduled && ($publishedAt === null || ! $publishedAt->isFuture())) {
            throw ValidationException::withMessages(['published_at' => __('articles.errors.pick_date_time_future_schedule_article')]);
        }

        $data['status'] = $status;
        $data['published_at'] = $publishedAt;

        return $data;
    }

    /**
     * Image SEO: a published or scheduled article with a featured image needs alt text.
     */
    protected function assertImageAlt(array $data, ?Article $article = null): void
    {
        $status = $data['status'] ?? $article?->status;
        $status = $status instanceof ArticleStatus ? $status : ArticleStatus::tryFrom((string) $status);

        if (! in_array($status, [ArticleStatus::Published, ArticleStatus::Scheduled], true)) {
            return;
        }

        $image = (array_key_exists('featured_image', $data) ? $data['featured_image'] : $article?->featured_image)
            ?: (array_key_exists('featured_image_url', $data) ? $data['featured_image_url'] : $article?->featured_image_url);
        $alt = array_key_exists('featured_image_alt', $data) ? $data['featured_image_alt'] : $article?->featured_image_alt;

        if (filled($image) && blank(trim((string) $alt))) {
            throw ValidationException::withMessages([
                'featured_image_alt' => __('articles.errors.add_alt_text_featured_image_before'),
            ]);
        }
    }

    /**
     * @return list<int>
     */
    protected function tagIds(array $tags): array
    {
        return array_values(array_map('intval', array_filter($tags, 'is_numeric')));
    }
}
