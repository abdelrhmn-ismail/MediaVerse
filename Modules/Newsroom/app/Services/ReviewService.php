<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Services\ArticleService;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;
use Modules\Newsroom\Support\EditDiff;
use Modules\Newsroom\Support\HtmlCleaner;

/**
 * The review queue: approve or reject articles the newsroom wrote, five other headlines, a section
 * rewritten on request. Every decision is remembered on the story ("approved" = published without
 * changes, "edited", "rejected"), which is how a category and article type earn the trust to
 * publish on their own (ConfidenceService). Decisions made elsewhere (the articles list, Telegram)
 * are picked up by recordOutcomes().
 */
class ReviewService
{
    /** A draft left this long after review counts as rejected. */
    public const DRAFT_REJECTED_DAYS = 7;

    public function __construct(
        protected StoryRepositoryInterface $stories,
        protected ArticleService $articles,
        protected AiService $ai,
    ) {
    }

    /** Fingerprint of the article as the newsroom wrote it. */
    public static function hash(Article $article): string
    {
        return sha1($article->title."\n".$article->body);
    }

    public function approve(Article $article, ?int $adminUserId = null): Article
    {
        if ($article->status !== ArticleStatus::Pending) {
            throw ValidationException::withMessages(['article' => __('newsroom.errors.not_pending')]);
        }

        $story = $this->stories->findByArticle($article->id);
        $clean = $story?->written_hash === self::hash($article);
        $article = $this->articles->publish($article, $adminUserId);

        if ($story !== null && $story->written_hash !== null) {
            $this->record($story, $clean ? 'approved' : 'edited');
        }

        return $article;
    }

    /**
     * @param  iterable<Article>  $articles
     */
    public function approveMany(iterable $articles, ?int $adminUserId = null): int
    {
        $count = 0;

        foreach ($articles as $article) {
            if ($article->status === ArticleStatus::Pending) {
                $this->approve($article, $adminUserId);
                $count++;
            }
        }

        return $count;
    }

    /** Back to drafts, with the reason kept on the story. */
    public function reject(Article $article, string $reason, ?int $adminUserId = null): Article
    {
        $story = $this->stories->findByArticle($article->id);
        $article = $this->articles->unpublish($article, $adminUserId);

        if ($story !== null && $story->written_hash !== null) {
            $this->record($story, 'rejected', $reason);
        }

        return $article;
    }

    /**
     * Outcomes of articles decided outside the queue: published (approved or edited), archived,
     * deleted, or still a draft a week later (rejected). Returns how many were recorded.
     */
    public function recordOutcomes(int $limit = 100): int
    {
        $recorded = 0;

        foreach ($this->stories->awaitingOutcome($limit) as $story) {
            $article = $story->article;

            $outcome = match (true) {
                $article === null, $article->trashed(), $article->status === ArticleStatus::Archived => 'rejected',
                in_array($article->status, [ArticleStatus::Published, ArticleStatus::Scheduled], true) => self::hash($article) === $story->written_hash ? 'approved' : 'edited',
                $article->status === ArticleStatus::Draft && $article->updated_at?->lt(now()->subDays(self::DRAFT_REJECTED_DAYS)) => 'rejected',
                default => null,
            };

            if ($outcome !== null) {
                $this->record($story, $outcome);
                $recorded++;
            }
        }

        return $recorded;
    }

    /**
     * Five other headlines for the article, from its text only.
     *
     * @return list<string>
     */
    public function headlines(Article $article): array
    {
        $result = $this->ai->json(
            'headline',
            'You are a news editor for an English news site. You write clear, accurate headlines: no clickbait, no question headlines, no claims the article does not make.',
            "Current headline: {$article->title}\n"
            .'Article: '.Str::limit(trim((string) preg_replace('/\s+/u', ' ', strip_tags($article->bodyHtml()))), 3000)."\n\n"
            .'Write 5 different headlines (50 to 75 characters each, the main subject first, a number or a strong verb where the text gives one). '
            .'Return JSON: {"headlines": ["...", "...", "...", "...", "..."]}.',
            600,
            ['article_id' => $article->id],
        );

        return array_values(array_slice(array_filter(array_map(
            static fn (mixed $h): string => Str::limit(trim(strip_tags((string) $h)), 120, ''),
            (array) ($result->data['headlines'] ?? []),
        ), static fn (string $h): bool => $h !== ''), 0, 5));
    }

    public function useHeadline(Article $article, string $title, ?int $adminUserId = null): Article
    {
        // A live article keeps its address; a pending one gets a matching one.
        return $this->articles->update($article, ['title' => $title] + ($article->isLive() ? ['slug' => $article->slug] : []), $adminUserId);
    }

    /**
     * The sections an editor can ask to rewrite: index => sub-heading (null = the opening, before
     * the first sub-heading). The sources list is left out.
     *
     * @return array<int, string|null>
     */
    public function sections(Article $article): array
    {
        $sections = [];

        foreach (self::split((string) $article->body) as $i => $part) {
            $heading = preg_match('#^<h2[^>]*>(.*?)</h2>#is', $part, $m) === 1 ? trim(html_entity_decode(strip_tags($m[1]))) : null;

            if ($heading !== 'Sources' && trim(strip_tags($part)) !== '') {
                $sections[$i] = $heading;
            }
        }

        return $sections;
    }

    /** Rewrites one section by the editor's instruction, from the story's notes only. */
    public function rewriteSection(Article $article, int $index, string $instruction, ?int $adminUserId = null): Article
    {
        $parts = self::split((string) $article->body);

        if (! array_key_exists($index, $this->sections($article))) {
            throw ValidationException::withMessages(['section' => __('newsroom.errors.no_section')]);
        }

        $notes = $this->stories->findByArticle($article->id)?->notes['facts'] ?? [];
        preg_match_all('#href="(/[^"]*)"#i', $parts[$index], $links);
        $heading = preg_match('#^(<h2[^>]*>.*?</h2>)#is', $parts[$index], $m) === 1 ? $m[1] : '';

        $result = $this->ai->json(
            'rewrite',
            'You are a senior news editor. You rewrite one section of an article as asked. Use only facts already in the section or in the research notes; never invent numbers, quotes or events.',
            "Article headline: {$article->title}\n"
            .'Research notes: '.json_encode($notes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n\n"
            ."Section (HTML):\n{$parts[$index]}\n\n"
            ."Editor's instruction: {$instruction}\n\n"
            .'Return JSON: {"html": "the rewritten section in simple HTML (p, h3, ul, ol, li, strong, em, a, blockquote)'.($heading !== '' ? ', without its h2' : '').'"}.',
            2500,
            ['article_id' => $article->id],
        );

        $html = HtmlCleaner::clean((string) ($result->data['html'] ?? ''), array_map(static fn (string $p): string => rtrim($p, '/'), $links[1]));
        $html = (string) preg_replace('#<h2[^>]*>.*?</h2>#is', '', $html);

        if (trim(strip_tags($html)) === '') {
            throw ValidationException::withMessages(['section' => __('newsroom.errors.rewrite_failed')]);
        }

        $parts[$index] = ($heading !== '' ? $heading."\n" : '').trim($html)."\n";

        return $this->articles->update($article, ['body' => implode('', $parts)], $adminUserId);
    }

    /** @return list<string> the body cut before each h2 (the first part is the opening) */
    protected static function split(string $body): array
    {
        return preg_split('/(?=<h2[\s>])/i', $body) ?: [$body];
    }

    protected function record(Story $story, string $outcome, ?string $reason = null): void
    {
        $notes = (array) $story->notes;

        if ($reason !== null) {
            $notes['rejected_because'] = Str::limit($reason, 500, '');
        }

        // What the editor changed, for the weekly style lessons (StyleLearningService).
        $draft = $notes['draft'] ?? null;
        $article = $story->article;
        if ($outcome === 'edited' && is_array($draft) && $article !== null) {
            $notes['edits'] = EditDiff::changes((string) ($draft['title'] ?? ''), (string) ($draft['body'] ?? ''), $article->title, (string) $article->body);
        }

        $this->stories->update($story, [
            'review_outcome' => $outcome,
            'reviewed_at' => now(),
            'notes' => $notes,
        ]);
    }
}
