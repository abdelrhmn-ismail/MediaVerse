<?php

declare(strict_types=1);

namespace Modules\Comments\Http\Controllers\Front;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Comments\Services\CommentService;

/**
 * The comment form under articles (every theme). Always goes back to the article's
 * comments, with a notice, or with the errors in the "comment" error bag.
 */
class CommentController
{
    public function store(Request $request, CommentService $comments): RedirectResponse
    {
        $article = $comments->findLiveArticle((int) $request->input('article_id')) ?? abort(404);
        $back = $article->url().'#comments';

        // Honeypot: bots fill every field. Pretend it worked and keep nothing.
        if (filled($request->input('website'))) {
            return redirect($back)->with('comment_notice', CommentService::NOTICE_PENDING);
        }

        try {
            $comment = $comments->submit(
                $article,
                $request->only(['author_name', 'author_email', 'body', 'parent_id']),
                $request->ip(),
                $request->userAgent(),
            );
        } catch (ValidationException $e) {
            return redirect($article->url().'#comment-form')
                ->withErrors($e->errors(), 'comment')
                ->withInput($request->only(['author_name', 'author_email', 'body', 'parent_id']));
        }

        return redirect($back)->with('comment_notice', $comment->isApproved() ? CommentService::NOTICE_PUBLISHED : CommentService::NOTICE_PENDING);
    }
}
