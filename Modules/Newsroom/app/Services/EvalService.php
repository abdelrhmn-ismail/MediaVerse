<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Illuminate\Support\Str;
use Modules\Articles\Models\Article;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Repositories\Contracts\EvalRepositoryInterface;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;
use Modules\Newsroom\Support\HtmlCleaner;

/**
 * The writer's eval set: fixed topics per niche (config newsroom.eval) written by the normal
 * writer and scored out of 100 on facts (30), sources (15), structure (15), length (15), SEO
 * fields (15) and originality (10). The drafts are deleted after scoring; the scores stay, per
 * prompt version (WriterService::PROMPT_VERSION). A prompt change ships only if the average does
 * not drop against the last run of the previous version.
 */
class EvalService
{
    public function __construct(
        protected WriterService $writer,
        protected ArticleService $articles,
        protected NewsroomService $newsroom,
        protected EvalRepositoryInterface $evals,
        protected StoryRepositoryInterface $stories,
    ) {
    }

    /** @return list<string> the eval topics of the current site's niche */
    public function topics(): array
    {
        $niche = tenant()?->niche instanceof SiteNiche ? tenant()->niche->value : 'news';

        return array_values((array) config("newsroom.eval.{$niche}", []));
    }

    /**
     * Writes and scores up to $limit topics. Returns the run id, its average and the previous
     * version's average (null when there is none).
     *
     * @return array{run: string, version: string, score: float, previous: float|null, results: list<array{topic: string, score: int, error: string|null}>}
     */
    public function run(int $limit = 5): array
    {
        $run = now()->format('Ymd-His').'-'.Str::lower(Str::random(4));
        $results = [];

        foreach (array_slice($this->topics(), 0, $limit) as $topic) {
            $outcome = $this->writer->writeFromTopic($topic, ArticleType::News);
            $article = $outcome['article'];
            $parts = $article !== null ? $this->score($article, $outcome) : [];
            $score = array_sum($parts);

            $this->evals->create([
                'run' => $run,
                'prompt_version' => WriterService::PROMPT_VERSION,
                'topic' => Str::limit($topic, 250, ''),
                'score' => $score,
                'parts' => $parts,
                'problems' => $outcome['problems'],
                'words' => $outcome['words'],
                'tokens' => $outcome['tokens'],
                'error' => $outcome['error'],
            ]);

            // Eval drafts never stay on the site, nor in the newsroom's lists.
            if ($article !== null) {
                $this->articles->forceDelete($article);
            }
            $this->stories->delete($outcome['story']);

            $results[] = ['topic' => $topic, 'score' => $score, 'error' => $outcome['error']];
        }

        $average = $results === [] ? 0.0 : round(array_sum(array_column($results, 'score')) / count($results), 1);

        return ['run' => $run, 'version' => WriterService::PROMPT_VERSION, 'score' => $average, 'previous' => $this->previousScore(), 'results' => $results];
    }

    /**
     * @param  array{held: bool, words: int, problems: list<string>, story: \Modules\Newsroom\Models\Story}  $outcome
     * @return array{facts: int, sources: int, structure: int, length: int, seo: int, originality: int}
     */
    public function score(Article $article, array $outcome): array
    {
        $body = (string) $article->body;
        // Only what still blocked after the revision counts against facts (warnings are SEO and style).
        $problems = array_map('strval', (array) ($outcome['story']->notes['problems'] ?? []));
        $copied = array_filter($problems, static fn (string $p): bool => str_starts_with($p, 'Too close to source'));
        $facts = array_diff($problems, $copied);
        $sources = count((array) ($outcome['story']->sources ?? []));
        $length = $this->newsroom->length(ArticleType::News);
        $words = HtmlCleaner::words($body);
        $seo = $article->seo;

        return [
            'facts' => $outcome['held'] ? 0 : max(0, 30 - 10 * count($facts)),
            'sources' => $sources >= 3 ? 15 : ($sources === 2 ? 8 : 0),
            'structure' => (str_contains($body, 'Key points') ? 5 : 0) + (substr_count($body, '<h2') >= 3 ? 5 : 0) + (str_contains($body, 'What it means for you') ? 5 : 0),
            'length' => $words >= $length['min'] && $words <= $length['max'] * 1.15 ? 15 : ($words >= $length['min'] * 0.8 ? 8 : 0),
            'seo' => (mb_strlen((string) $seo?->meta_title) > 0 && mb_strlen((string) $seo?->meta_title) <= 60 ? 5 : 0)
                + (mb_strlen((string) $seo?->meta_description) >= 110 && mb_strlen((string) $seo?->meta_description) <= 160 ? 5 : 0)
                + ($seo?->focus_keyword && Str::contains(Str::lower($article->title), Str::lower((string) $seo->focus_keyword)) ? 5 : 0),
            'originality' => $copied === [] ? 10 : 0,
        ];
    }

    /** @return list<array{run: string, prompt_version: string, topics: int, score: float, at: string}> */
    public function history(int $limit = 10): array
    {
        return $this->evals->runs($limit);
    }

    /** Average of the last run of an earlier prompt version. */
    protected function previousScore(): ?float
    {
        foreach ($this->evals->runs(50) as $run) {
            if ($run['prompt_version'] !== WriterService::PROMPT_VERSION) {
                return $run['score'];
            }
        }

        return null;
    }
}
