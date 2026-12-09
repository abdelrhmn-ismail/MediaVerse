<?php

declare(strict_types=1);

namespace Modules\Articles\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Correction;
use Modules\Articles\Repositories\Contracts\CorrectionRepositoryInterface;

/**
 * Open corrections: an editor writes what was wrong and what is right; a dated note goes at the
 * top of the article (which counts as an update: dateModified changes) and the correction is
 * listed on the site's /corrections page.
 */
class CorrectionService
{
    public const PER_PAGE = 30;

    public function __construct(
        protected CorrectionRepositoryInterface $corrections,
        protected ArticleService $articles,
    ) {
    }

    /** @throws ValidationException */
    public function add(Article $article, string $text, ?int $adminUserId = null): Correction
    {
        $text = Str::limit(trim(strip_tags($text)), 1000, '');

        if (mb_strlen($text) < 10) {
            throw ValidationException::withMessages(['text' => __('articles.errors.correction_too_short')]);
        }

        $note = '<p><em><strong>Correction, '.e(now()->format('F j, Y')).':</strong> '.e($text).'</em></p>';
        $this->articles->update($article, ['body' => $note."\n".(string) $article->body], $adminUserId);

        /** @var Correction $correction */
        $correction = $this->corrections->create(['article_id' => $article->id, 'text' => $text, 'created_by' => $adminUserId]);

        return $correction;
    }

    public function forPublicPage(): LengthAwarePaginator
    {
        return $this->corrections->paginateOfLiveArticles(self::PER_PAGE);
    }
}
