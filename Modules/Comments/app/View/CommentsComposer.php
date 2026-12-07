<?php

declare(strict_types=1);

namespace Modules\Comments\View;

use Illuminate\View\View;
use Modules\Articles\Models\Article;
use Modules\Comments\Services\CommentService;

/**
 * Gives the article page of every theme $comments: what <x-theme::comments /> shows
 * (CommentService::thread() plus "notice", the message after sending a comment).
 */
class CommentsComposer
{
    public function __construct(protected CommentService $comments)
    {
    }

    public function compose(View $view): void
    {
        $article = $view->getData()['article'] ?? null;

        if (! tenancy()->initialized || ! $article instanceof Article) {
            return;
        }

        $view->with('comments', $this->comments->thread($article) + [
            'notice' => session('comment_notice'),
        ]);
    }
}
