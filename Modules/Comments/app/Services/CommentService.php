<?php

declare(strict_types=1);

namespace Modules\Comments\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Comments\Enums\CommentStatus;
use Modules\Comments\Models\Comment;
use Modules\Comments\Repositories\Contracts\CommentRepositoryInterface;
use Modules\Core\Events\GoalReached;
use Modules\Sites\Services\SiteSettingsService;

/**
 * Reader comments of the current site: the form under articles, the moderation queue
 * (pending / approved / spam) and the site's comment settings.
 *
 * Comments are open on an article when the site has comments on ("comments.enabled")
 * and the article's "Comments" switch (allow_comments) is on. New comments wait for
 * moderation unless the site auto-approves them ("comments.auto_approve").
 */
class CommentService
{
    public const NOTICE_PENDING = 'Thanks! Your comment is awaiting moderation.';

    public const NOTICE_PUBLISHED = 'Thanks! Your comment is published.';

    public function __construct(
        protected CommentRepositoryInterface $comments,
        protected ArticleRepositoryInterface $articles,
        protected SiteSettingsService $settings,
    ) {
    }

    /** @return array{enabled: bool, auto_approve: bool, require_email: bool} */
    public function settings(): array
    {
        return [
            'enabled' => (bool) $this->settings->get('comments.enabled', true),
            'auto_approve' => (bool) $this->settings->get('comments.auto_approve', false),
            'require_email' => (bool) $this->settings->get('comments.require_email', true),
        ];
    }

    public function isOpen(Article $article): bool
    {
        return $this->settings()['enabled'] && (bool) $article->allow_comments;
    }

    /** A published, live article (comments can only be sent to those). */
    public function findLiveArticle(int $articleId): ?Article
    {
        return $articleId > 0 ? $this->articles->liveByIds([$articleId])->first() : null;
    }

    /**
     * What the comments block under an article shows (every theme gets the same data).
     *
     * @return array{show: bool, open: bool, items: Collection<int, Comment>, count: int, articleId: int, requireEmail: bool, moderated: bool, maxLength: int}
     */
    public function thread(Article $article): array
    {
        $settings = $this->settings();
        $open = $this->isOpen($article);
        $items = $settings['enabled'] ? $this->comments->approvedThread($article->id) : new Collection;
        $count = $items->count() + $items->sum(fn (Comment $comment): int => $comment->replies->count());

        return [
            // Site comments off: nothing at all. Article closed: the comments it already has.
            'show' => $settings['enabled'] && ($open || $count > 0),
            'open' => $open,
            'items' => $items,
            'count' => $count,
            'articleId' => $article->id,
            'requireEmail' => $settings['require_email'],
            'moderated' => ! $settings['auto_approve'],
            'maxLength' => $this->maxLength(),
        ];
    }

    /**
     * A reader's comment (or reply) from the site.
     *
     * @param  array{author_name?: mixed, author_email?: mixed, body?: mixed, parent_id?: mixed}  $input
     *
     * @throws ValidationException when comments are closed or the input is not valid
     */
    public function submit(Article $article, array $input, ?string $ip = null, ?string $userAgent = null): Comment
    {
        if (! $this->isOpen($article)) {
            throw ValidationException::withMessages(['body' => __('comments.errors.comments_closed_article')]);
        }

        $settings = $this->settings();
        $data = $this->validated($input, $settings['require_email']);
        $parentId = $this->replyParentId($article, $input['parent_id'] ?? null);
        $approved = $settings['auto_approve'];

        /** @var Comment $comment */
        $comment = $this->comments->create($data + [
            'article_id' => $article->id,
            'parent_id' => $parentId,
            'status' => $approved ? CommentStatus::Approved : CommentStatus::Pending,
            'approved_at' => $approved ? now() : null,
            'ip_hash' => $ip !== null && $ip !== '' ? hash_hmac('sha256', $ip, (string) config('app.key')) : null,
            'user_agent' => $userAgent !== null ? Str::limit($userAgent, 250, '') : null,
        ]);

        GoalReached::dispatch(GoalReached::COMMENT, $article->getMorphClass(), $article->id);

        return $comment;
    }

    /** Admin reply, published at once. Replying to a pending comment approves it too. */
    public function reply(Comment $comment, string $body, string $authorName, ?string $authorEmail = null): Comment
    {
        $data = $this->validated(['author_name' => $authorName, 'author_email' => $authorEmail, 'body' => $body], requireEmail: false);
        $parent = $comment->isReply() ? ($this->comments->find($comment->parent_id) ?? $comment) : $comment;

        if (! $parent->isApproved()) {
            $this->approve($parent);
        }

        /** @var Comment */
        return $this->comments->create($data + [
            'article_id' => $parent->article_id,
            'parent_id' => $parent->id,
            'status' => CommentStatus::Approved,
            'approved_at' => now(),
        ]);
    }

    public function approve(Comment $comment): Comment
    {
        /** @var Comment */
        return $this->comments->update($comment, [
            'status' => CommentStatus::Approved,
            'approved_at' => $comment->approved_at ?? now(),
        ]);
    }

    /** Back to the moderation queue (hidden from the site). */
    public function unapprove(Comment $comment): Comment
    {
        /** @var Comment */
        return $this->comments->update($comment, ['status' => CommentStatus::Pending, 'approved_at' => null]);
    }

    public function markAsSpam(Comment $comment): Comment
    {
        /** @var Comment */
        return $this->comments->update($comment, ['status' => CommentStatus::Spam, 'approved_at' => null]);
    }

    /**
     * Admin edit of the name, email and text.
     *
     * @param  array{author_name?: mixed, author_email?: mixed, body?: mixed}  $input
     */
    public function update(Comment $comment, array $input): Comment
    {
        /** @var Comment */
        return $this->comments->update($comment, $this->validated($input, requireEmail: false));
    }

    /** Deletes the comment and its replies. */
    public function delete(Comment $comment): void
    {
        $this->comments->delete($comment);
    }

    public function pendingCount(): int
    {
        return $this->comments->countByStatus(CommentStatus::Pending);
    }

    /** @return array{pending: int, approved: int, spam: int} */
    public function counts(): array
    {
        return [
            'pending' => $this->comments->countByStatus(CommentStatus::Pending),
            'approved' => $this->comments->countByStatus(CommentStatus::Approved),
            'spam' => $this->comments->countByStatus(CommentStatus::Spam),
        ];
    }

    public function maxLength(): int
    {
        return (int) config('comments.max_length', 5000);
    }

    /**
     * @return array{author_name: string, author_email: ?string, body: string}
     *
     * @throws ValidationException
     */
    protected function validated(array $input, bool $requireEmail): array
    {
        $data = [
            'author_name' => trim((string) ($input['author_name'] ?? '')),
            'author_email' => Str::lower(trim((string) ($input['author_email'] ?? ''))) ?: null,
            'body' => trim(str_replace("\r\n", "\n", (string) ($input['body'] ?? ''))),
        ];

        Validator::make($data, [
            'author_name' => ['required', 'string', 'max:80'],
            'author_email' => [$requireEmail ? 'required' : 'nullable', 'email:rfc', 'max:254'],
            'body' => ['required', 'string', 'min:2', 'max:'.$this->maxLength()],
        ], [], [
            'author_name' => 'name',
            'author_email' => 'email',
            'body' => 'comment',
        ])->validate();

        return $data;
    }

    /**
     * The comment a reply goes under: an approved comment of the same article. A reply
     * to a reply goes under the same top-level comment (one level of replies).
     *
     * @throws ValidationException
     */
    protected function replyParentId(Article $article, mixed $parentId): ?int
    {
        if (blank($parentId)) {
            return null;
        }

        /** @var Comment|null $parent */
        $parent = is_numeric($parentId) ? $this->comments->find((int) $parentId) : null;

        if ($parent === null || $parent->article_id !== $article->id || ! $parent->isApproved()) {
            throw ValidationException::withMessages(['parent_id' => __('comments.errors.comment_replied_no_longer_available')]);
        }

        return $parent->parent_id ?? $parent->id;
    }
}
