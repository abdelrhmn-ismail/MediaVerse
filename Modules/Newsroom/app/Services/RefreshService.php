<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Analytics\Repositories\Contracts\ReportRepositoryInterface;
use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\RefreshStatus;
use Modules\Newsroom\Enums\ReviewMode;
use Modules\Newsroom\Models\Refresh;
use Modules\Newsroom\Repositories\Contracts\RefreshRepositoryInterface;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;
use Modules\Newsroom\Support\HtmlCleaner;
use Modules\Seo\Repositories\Contracts\SearchConsoleRepositoryInterface;
use Modules\Seo\Services\SearchConsoleReportService;
use Modules\Seo\Services\SeoService;
use Throwable;

/**
 * Refreshes old live articles (phase 19 step 1). Once a day it picks articles that need it:
 * - Google clicks fell 40%+ in 14 days (Search Console);
 * - views fell 40%+ in 14 days (Analytics);
 * - the title names a past year ("Best ETFs for 2025");
 * - prices in the text are 5%+ away from the live Markets price.
 * Dated reports the newsroom wrote (news, fast lane, event pieces, data articles) are left alone.
 *
 * The AI reads fresh sources and rewrites the article: same URL, same structure, same internal
 * links, the searches the page already gets on Google covered, and a list of what changed. The
 * quality gate checks it (the old text counts as a source, so only new claims need the new notes).
 * Then the site's review mode decides: wait for an editor (Content › Refreshes), or apply it.
 * Applying puts a dated "Updated" line at the top and adds the new sources; the URL never changes.
 */
class RefreshService
{
    /** Articles younger than this are not refreshed. */
    public const MIN_AGE_DAYS = 30;

    /** An article is looked at again at most this often (whatever happened to its last refresh). */
    public const RECHECK_DAYS = 60;

    /** Share of views or clicks lost (last 14 days against the 14 before). */
    public const DROP = 0.4;

    /** Views the 14 days before need, so small numbers do not count as a fall. */
    public const MIN_VIEWS = 30;

    /** Old articles looked at in one run. */
    public const SCAN = 500;

    /** Lanes of dated reports (WriterService). */
    public const DATED_LANES = [WriterService::FAST_LANE, WriterService::PREVIEW_LANE, WriterService::RESULT_LANE, WriterService::DATA_LANE];

    /** Characters of the current text the AI and the fact check get. */
    public const TEXT_LIMIT = 9000;

    public function __construct(
        protected RefreshRepositoryInterface $refreshes,
        protected StoryRepositoryInterface $stories,
        protected ArticleRepositoryInterface $articleRepository,
        protected ArticleService $articles,
        protected ReportRepositoryInterface $reports,
        protected SearchConsoleRepositoryInterface $searchConsole,
        protected SearchConsoleReportService $searchReport,
        protected ResearchService $research,
        protected AiService $ai,
        protected QualityGateService $gate,
        protected ConfidenceService $confidence,
        protected LiveNumbersService $liveNumbers,
        protected NewsroomService $newsroom,
    ) {
    }

    /**
     * The day's run: writes refreshes for the articles that need one most, up to the site's daily
     * limit, and applies the ones the review mode allows.
     *
     * @return array{looked_at: int, written: int, applied: int, skipped: int, failed: int}
     */
    public function run(?int $limit = null, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $result = ['looked_at' => 0, 'written' => 0, 'applied' => 0, 'skipped' => 0, 'failed' => 0];
        $left = $this->newsroom->refreshesPerDay() - $this->refreshes->countSince($now->startOfDay(), sections: false);
        $limit = min($limit ?? $left, $left);

        if ($limit <= 0) {
            return $result;
        }

        foreach ($this->candidates($limit, $now) as $candidate) {
            $refresh = $this->refresh($candidate['article'], $candidate['reasons']);
            $result['looked_at']++;

            match ($refresh->status) {
                RefreshStatus::Pending => $result['written']++,
                RefreshStatus::Applied => $result['applied']++,
                RefreshStatus::Skipped => $result['skipped']++,
                default => $result['failed']++,
            };
        }

        return $result;
    }

    /**
     * Old live articles that need a refresh, the most reasons first.
     *
     * @return list<array{article: Article, reasons: list<array{kind: string, detail: string}>}>
     */
    public function candidates(int $limit = 10, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $old = $this->articleRepository->livePublishedBetween(CarbonImmutable::create(2000), $now->subDays(self::MIN_AGE_DAYS), self::SCAN);

        $skip = [
            ...$this->refreshes->articleIdsSince($now->subDays(self::RECHECK_DAYS)),
            ...$this->stories->datedArticleIds($old->pluck('id')->map(static fn ($id): int => (int) $id)->all(), self::DATED_LANES),
        ];
        $old = $old->reject(static fn (Article $a): bool => in_array((int) $a->id, $skip, true) || $a->is_breaking)->keyBy('id');

        if ($old->isEmpty()) {
            return [];
        }

        /** @var array<int, list<array{kind: string, detail: string}>> $reasons */
        $reasons = [];
        $weight = [];

        // Views fell (Analytics roll-ups).
        $ids = $old->keys()->map(static fn ($id): string => (string) $id)->all();
        $recent = $this->reports->forValues('article', $ids, $now->subDays(13)->startOfDay(), $now);
        $before = $this->reports->forValues('article', $ids, $now->subDays(27)->startOfDay(), $now->subDays(14)->endOfDay());

        foreach ($before as $id => $row) {
            $was = (int) $row->page_views;
            $is = (int) ($recent->get($id)->page_views ?? 0);

            if ($was >= self::MIN_VIEWS && $is <= $was * (1 - self::DROP)) {
                $reasons[(int) $id][] = ['kind' => 'views', 'detail' => "Views fell from {$was} to {$is} (last 14 days against the 14 before)."];
                $weight[(int) $id] = ($weight[(int) $id] ?? 0) + ($was - $is);
            }
        }

        // Google clicks fell (Search Console).
        $last = $this->searchConsole->lastDate();

        if ($last !== null) {
            foreach ($this->searchReport->decaying(CarbonImmutable::instance($last), 50) as $row) {
                $article = $row['article'];

                if ($article !== null && $old->has($article->id)) {
                    $reasons[(int) $article->id][] = ['kind' => 'clicks', 'detail' => "Google clicks fell from {$row['before']} to {$row['now']} (last 14 days against the 14 before)."];
                    $weight[(int) $article->id] = ($weight[(int) $article->id] ?? 0) + ($row['before'] - $row['now']) * 3;
                }
            }
        }

        foreach ($old as $id => $article) {
            // A past year in the title.
            if (preg_match_all('/\b(20\d\d)\b/', $article->title, $years) > 0 && min(array_map('intval', $years[1])) < (int) $now->year) {
                $reasons[(int) $id][] = ['kind' => 'year', 'detail' => 'The title names a past year.'];
                $weight[(int) $id] = ($weight[(int) $id] ?? 0) + 50;
            }

            // Prices far from the live ones (finance, real prices only).
            $prices = $this->liveNumbers->check($article->bodyHtml());

            if ($prices !== []) {
                $reasons[(int) $id][] = ['kind' => 'prices', 'detail' => $prices[0]];
                $weight[(int) $id] = ($weight[(int) $id] ?? 0) + 40;
            }
        }

        uksort($reasons, static fn (int $a, int $b): int => [count($reasons[$b]), $weight[$b] ?? 0] <=> [count($reasons[$a]), $weight[$a] ?? 0]);

        $list = [];

        foreach (array_slice($reasons, 0, $limit, true) as $id => $why) {
            $list[] = ['article' => $old->get($id), 'reasons' => $why];
        }

        return $list;
    }

    /**
     * Writes a refresh of one article and files it by the review mode.
     *
     * @param  list<array{kind: string, detail: string}>  $reasons
     */
    public function refresh(Article $article, array $reasons = [], ?int $adminUserId = null): Refresh
    {
        $reasons = $reasons !== [] ? $reasons : [['kind' => 'manual', 'detail' => 'Asked for by an editor.']];
        $story = $this->stories->findByArticle((int) $article->id);
        $type = $story?->type instanceof ArticleType ? $story->type : null;
        $context = ['story_id' => $story?->id, 'article_id' => $article->id];
        $tokens = 0;

        /** @var Refresh $refresh */
        $refresh = $this->refreshes->create(['article_id' => $article->id, 'status' => RefreshStatus::Failed, 'reasons' => $reasons]);

        try {
            [$main] = self::split($article->bodyHtml());
            $queries = $this->searchReport->queriesFor($article->url(), 10);
            $keywords = array_values(array_filter([$article->seo?->focus_keyword, ...array_column(array_slice($queries, 0, 3), 'query')]));

            $research = $this->research->research(trim($article->title.' '.implode(' ', array_slice($keywords, 0, 2))), [], $context, true);
            $tokens += $research['tokens'];

            if ($research['sources'] === []) {
                return $this->failed($refresh, 'No fresh sources were found for this article.', $tokens);
            }

            $answer = $this->ask($article, $type, $main, $research, $reasons, $queries, $context);
            $tokens += $answer['tokens'];

            if (! $answer['refresh']) {
                $this->refreshes->update($refresh, ['status' => RefreshStatus::Skipped, 'error' => $answer['why'] ?: 'Nothing worth changing.', 'tokens' => $tokens]);

                return $refresh;
            }

            return $this->file($refresh, $article, $story?->id, $answer, $research, $this->length($type, HtmlCleaner::words($main)), $main, $tokens);
        } catch (Throwable $e) {
            return $this->failed($refresh, $e->getMessage(), $tokens);
        }
    }

    /**
     * Adds a section that answers a Google search the article ranks 8–20 for (phase 19 step 2).
     * Written from fresh sources, checked by the gate, and filed like a refresh (Content › Refreshes).
     */
    public function addSection(Article $article, string $query, string $detail, ?int $adminUserId = null): Refresh
    {
        $story = $this->stories->findByArticle((int) $article->id);
        $context = ['story_id' => $story?->id, 'article_id' => $article->id];
        $tokens = 0;

        /** @var Refresh $refresh */
        $refresh = $this->refreshes->create(['article_id' => $article->id, 'status' => RefreshStatus::Failed, 'reasons' => [['kind' => 'search', 'detail' => $detail]]]);

        try {
            [$main] = self::split($article->bodyHtml());
            $research = $this->research->research($query, [], $context, true);
            $tokens += $research['tokens'];

            if ($research['sources'] === []) {
                return $this->failed($refresh, 'No fresh sources were found for this search.', $tokens);
            }

            $result = $this->ai->json(
                'section',
                'You are a senior editor of '.(tenant('name') ?? 'a news site').' who makes articles answer what readers search for. '
                .'Use ONLY facts from the current article and the notes; never invent numbers, quotes, names or events, and do not copy sentences from the sources.',
                'Today is '.now()->format('F j, Y').".\n"
                ."Article: {$article->title}\n"
                ."People find this article on Google with the search \"{$query}\", but it does not answer that search well yet.\n\n"
                ."Current article HTML:\n".Str::limit($main, self::TEXT_LIMIT, '')
                ."\n\nFresh research notes:\n".json_encode($research['notes'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n\n"
                .'If the article already answers the search fully, or the search does not fit the article, set "add" to false and say why. '
                .'Otherwise write ONE new section that answers the search directly: an <h2> heading close to the search words, then 120 to 300 words in short <p> paragraphs (a <ul> or a <table> when it helps). '
                .'It must fit the article and not repeat it. Only these tags: h2, h3, p, ul, ol, li, strong, em, table, thead, tbody, tr, th, td. '
                .'Return JSON: {"add": true or false, "why": "only when false: one sentence", "section_html": "...", "summary": "one sentence for readers: what was added"}.',
                1500,
                $context,
            );
            $tokens += $result->reply->tokens();

            $section = HtmlCleaner::clean((string) ($result->data['section_html'] ?? ''));

            if (! ($result->data['add'] ?? false) || HtmlCleaner::words($section) < 60 || ! str_contains($section, '<h2>')) {
                $why = Str::limit(trim(strip_tags((string) ($result->data['why'] ?? ''))), 300, '');
                $this->refreshes->update($refresh, ['status' => RefreshStatus::Skipped, 'error' => $why ?: 'The article already answers this search.', 'tokens' => $tokens]);

                return $refresh;
            }

            // Before the FAQ when there is one, else at the end of the article's own text.
            $body = str_contains($main, '<h2>FAQ</h2>') ? Str::replaceFirst('<h2>FAQ</h2>', $section."\n<h2>FAQ</h2>", $main) : $main."\n".$section;
            preg_match('#<h2>(.*?)</h2>#is', $section, $heading);
            $summary = Str::limit(trim(strip_tags((string) ($result->data['summary'] ?? ''))), 300, '');

            $answer = [
                'title' => $article->title, 'excerpt' => (string) $article->excerpt, 'body' => $body,
                'meta_title' => '', 'meta_description' => '', 'focus_keyword' => '',
                'summary' => $summary !== '' ? $summary : 'Adds a section on '.$query.'.',
                'changes' => ['Added the section "'.trim(strip_tags($heading[1] ?? $query)).'" for the Google search "'.$query.'".'],
                'model' => $result->modelKey(),
            ];
            $type = $story?->type instanceof ArticleType ? $story->type : null;
            $words = HtmlCleaner::words($body);

            return $this->file($refresh, $article, $story?->id, $answer, $research, ['min' => min($words, $this->length($type, $words)['min']), 'max' => max($words, $this->length($type, $words)['max'])], $main, $tokens);
        } catch (Throwable $e) {
            return $this->failed($refresh, $e->getMessage(), $tokens);
        }
    }

    /**
     * Checks the new text with the quality gate (the current text counts as a source), stores it
     * and applies it when the review mode allows.
     *
     * @param  array{title: string, excerpt: string, body: string, meta_title: string, meta_description: string, focus_keyword: string, summary: string, changes: list<string>, model: string}  $answer
     * @param  array{sources: list<array{url: string, title: string, site: string, text: string}>, notes: array<string, mixed>}  $research
     * @param  array{min: int, max: int}  $length
     */
    protected function file(Refresh $refresh, Article $article, ?int $storyId, array $answer, array $research, array $length, string $main, int $tokens): Refresh
    {
        $draft = [
            'title' => $answer['title'], 'excerpt' => $answer['excerpt'], 'body' => $answer['body'], 'words' => HtmlCleaner::words($answer['body']),
            'meta_title' => $answer['meta_title'] ?: (string) $article->seo?->meta_title, 'meta_description' => $answer['meta_description'] ?: (string) $article->seo?->meta_description,
            'focus_keyword' => ((string) $article->seo?->focus_keyword) ?: $answer['focus_keyword'], 'model' => $answer['model'],
        ];

        // The current text is a source too: only what is new has to come from the fresh notes.
        $notes = [...$research['notes'], 'current_article' => Str::limit(QualityGateService::text($main), self::TEXT_LIMIT, '')];
        $review = $this->gate->review($draft, ['sources' => $research['sources'], 'notes' => $notes], $length, $storyId, [(int) $article->id]);
        $tokens += $review['tokens'];

        $this->refreshes->update($refresh, [
            'status' => RefreshStatus::Pending,
            'title' => $answer['title'],
            'excerpt' => $answer['excerpt'],
            'body' => $answer['body'],
            'meta_title' => $answer['meta_title'] ?: null,
            'meta_description' => $answer['meta_description'] ?: null,
            'focus_keyword' => ((string) $article->seo?->focus_keyword) !== '' ? null : ($answer['focus_keyword'] ?: null),
            'summary' => $answer['summary'],
            'changes' => $answer['changes'],
            'sources' => array_map(static fn (array $s): array => ['url' => $s['url'], 'title' => $s['title'], 'site' => $s['site']], $research['sources']),
            'problems' => [...$review['blocking'], ...$review['warnings']],
            'tokens' => $tokens,
        ]);

        if ($this->mayApplyOnItsOwn($review, $article)) {
            $this->apply($refresh);
        }

        return $refresh;
    }

    /**
     * Puts the refresh on the article: new text, a dated "Updated" line at the top, the old and new
     * sources, the same URL.
     *
     * @throws ValidationException
     */
    public function apply(Refresh $refresh, ?int $adminUserId = null): Article
    {
        $article = $refresh->article;

        if ($refresh->status !== RefreshStatus::Pending || $article === null || (string) $refresh->body === '') {
            throw ValidationException::withMessages(['refresh' => __('newsroom.errors.refresh_not_pending')]);
        }

        // An editor changed the article after the refresh was written: applying would undo their work.
        if ($article->updated_at !== null && $article->updated_at->gt($refresh->created_at)) {
            throw ValidationException::withMessages(['refresh' => __('newsroom.errors.refresh_outdated')]);
        }

        [, $oldSources] = self::split($article->bodyHtml());
        $main = (string) $refresh->body;
        $note = '<p><em><strong>Updated '.e(now()->format('F j, Y')).':</strong> '.e((string) $refresh->summary).'</em></p>';
        $body = $note."\n".$main.$this->liveNumbers->table($main);

        if (tenant()?->niche === SiteNiche::Business) {
            $body .= "\n<p><em>".e(WriterService::DISCLAIMER).'</em></p>';
        }

        $body .= self::sourcesList([...(array) $refresh->sources, ...$oldSources]);
        // The other SEO fields are sent as they are; an article without a focus keyword gets the AI's.
        $seo = $article->seo !== null ? $article->seo->only(SeoService::FIELDS) : [];
        $seo['meta_title'] = $refresh->meta_title ?: ($seo['meta_title'] ?? null);
        $seo['meta_description'] = $refresh->meta_description ?: ($seo['meta_description'] ?? null);
        $seo['focus_keyword'] = ($seo['focus_keyword'] ?? null) ?: $refresh->focus_keyword;

        $article = $this->articles->update($article, [
            'title' => (string) $refresh->title,
            'slug' => $article->slug,
            'excerpt' => (string) $refresh->excerpt,
            'body' => $body,
            'seo' => $seo,
        ], $adminUserId);

        $this->refreshes->update($refresh, ['status' => RefreshStatus::Applied, 'applied_at' => now()]);
        $this->refreshes->dismissPendingOf((int) $article->id, (int) $refresh->id);

        return $article;
    }

    public function dismiss(Refresh $refresh): void
    {
        if ($refresh->status === RefreshStatus::Pending) {
            $this->refreshes->update($refresh, ['status' => RefreshStatus::Dismissed]);
        }
    }

    /** Sections added for Google searches since then (the daily limit of step 2). */
    public function countSectionsSince(CarbonImmutable $since): int
    {
        return $this->refreshes->countSince($since, sections: true);
    }

    public function countPending(): int
    {
        return $this->refreshes->countPending();
    }

    /**
     * The article's own text, and the sources of its "Sources" list. The live price table, the
     * disclaimer, the sources and an old "Updated" line are added again when a refresh is applied.
     *
     * @return array{0: string, 1: list<array{url: string, title: string, site: string}>}
     */
    public static function split(string $html): array
    {
        $sources = [];

        if (preg_match('#<h2>Sources</h2>\s*<ul>(.*?)</ul>#is', $html, $list) === 1) {
            preg_match_all('#<a href="([^"]+)"[^>]*>(.*?)</a>#is', $list[1], $links, PREG_SET_ORDER);

            foreach ($links as $link) {
                [$title, $site] = array_pad(explode(' — ', html_entity_decode(strip_tags($link[2])), 2), 2, '');
                $sources[] = ['url' => html_entity_decode($link[1]), 'title' => $site !== '' ? $title : '', 'site' => $site !== '' ? $site : $title];
            }
        }

        $cut = strlen($html);

        foreach (['<h2>Prices at publication</h2>', '<p><em>'.WriterService::DISCLAIMER, '<p><em>This article is for information only', '<h2>Sources</h2>'] as $marker) {
            $at = strpos($html, $marker);

            if ($at !== false && $at < $cut) {
                $cut = $at;
            }
        }

        $main = trim(substr($html, 0, $cut));
        $main = trim((string) preg_replace('#^(\s*<p><em><strong>Updated [^<]*</strong>.*?</em></p>)+#is', '', $main));

        return [$main, $sources];
    }

    /**
     * @param  array{sources: list<array{url: string, title: string, site: string, text: string}>, notes: array<string, mixed>}  $research
     * @param  list<array{kind: string, detail: string}>  $reasons
     * @param  list<array{query: string, clicks: int, impressions: int, position: float}>  $queries
     * @param  array{story_id: int|null, article_id: int}  $context
     * @return array{refresh: bool, why: string, title: string, excerpt: string, body: string, meta_title: string, meta_description: string, focus_keyword: string, summary: string, changes: list<string>, model: string, tokens: int}
     */
    protected function ask(Article $article, ?ArticleType $type, string $main, array $research, array $reasons, array $queries, array $context): array
    {
        $site = tenant();
        $niche = $site?->niche instanceof SiteNiche ? $site->niche->englishLabel() : 'news';
        $style = $this->newsroom->styleGuide();
        $length = $this->length($type, HtmlCleaner::words($main));
        $internal = self::internalPaths($main);

        $sources = '';
        foreach ($research['sources'] as $i => $source) {
            $sources .= '['.($i + 1)."] {$source['title']} ({$source['site']})\n";
        }

        $searches = implode("\n", array_map(static fn (array $q): string => "- \"{$q['query']}\" (position {$q['position']}, {$q['impressions']} impressions)", $queries));

        $result = $this->ai->json(
            'refresh',
            'You are a senior editor of '.($site?->name ?? 'a news site').", an English {$niche} site, who keeps older articles accurate and useful. "
            .'You update an existing article with the fresh research notes: keep what is still right, correct what is outdated, add what readers now need. '
            .'Use ONLY facts from the current article and the notes; never invent numbers, quotes, names or events, and do not copy sentences from the sources.'
            .($style !== '' ? "\n\nHouse style:\n{$style}" : ''),
            'Today is '.now()->format('F j, Y').".\n"
            ."Article: {$article->title}\n"
            .'Published: '.$article->published_at?->format('F j, Y')."\n"
            .($type !== null ? 'Article type: '.$type->englishLabel().' ('.$type->englishPurpose().").\n" : '')
            .'Why it needs a refresh: '.implode(' ', array_column($reasons, 'detail'))."\n"
            .($searches !== '' ? "Google searches the page is shown for (cover them naturally):\n{$searches}\n" : '')
            ."\nCurrent article HTML:\n".Str::limit($main, self::TEXT_LIMIT, '')
            ."\n\nFresh research notes:\n".json_encode($research['notes'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ."\n\nSources:\n{$sources}\n"
            .'First decide: is this a dated news report of a past event (it should stay a record of its day), or is there nothing worth changing? Then set "refresh" to false and say why. '
            .'Otherwise rewrite it. Keep the same subject and the same structure (Key points list, h2/h3 sections, FAQ if it has one), '
            ."keep every link to the site's own articles (href starting with /), update outdated numbers, dates and facts from the notes, and write {$length['min']} to {$length['max']} words. "
            .'The headline may change only to stay accurate; keep its main keyword. A year in the headline becomes '.now()->year.' only when the article now covers this year; otherwise remove the year. '
            .'Do not add a sources list, a title, an h1 or an "Updated" note: they are added separately. '
            .'Only these tags: h2, h3, p, ul, ol, li, strong, em, blockquote, table, thead, tbody, tr, th, td, a. '
            .'Return JSON: {"refresh": true or false, "why": "only when false: one sentence", "title": "...", "excerpt": "1-2 sentences, max 200 characters", "body_html": "...", '
            .'"meta_title": "max 60 characters", "meta_description": "max 155 characters", "focus_keyword": "main search keyword", '
            .'"summary": "one sentence for readers: what this update adds or corrects", "changes": ["each change, short, for the editor"]}.',
            min(12000, (int) ($length['max'] * 2.2) + 1500),
            $context,
        );

        $data = $result->data;
        $body = HtmlCleaner::clean((string) ($data['body_html'] ?? ''), $internal);
        $refresh = (bool) ($data['refresh'] ?? false) && HtmlCleaner::words($body) >= 150 && trim((string) ($data['title'] ?? '')) !== '';
        $clean = static fn (mixed $text, int $max): string => Str::limit(trim(strip_tags(is_scalar($text) ? (string) $text : '')), $max, '');

        return [
            'refresh' => $refresh,
            'why' => $clean($data['why'] ?? '', 300),
            'title' => $clean($data['title'] ?? '', 120),
            'excerpt' => $clean(($data['excerpt'] ?? '') ?: $article->excerpt, 300),
            'body' => $body,
            'meta_title' => $clean($data['meta_title'] ?? '', 70),
            'meta_description' => $clean($data['meta_description'] ?? '', 170),
            'focus_keyword' => $clean($data['focus_keyword'] ?? '', 100),
            'summary' => $clean(($data['summary'] ?? '') ?: 'This article was checked and updated with the latest information.', 300),
            'changes' => array_values(array_slice(array_filter(array_map(static fn (mixed $c): string => $clean($c, 300), (array) ($data['changes'] ?? []))), 0, 12)),
            'model' => $result->modelKey(),
            'tokens' => $result->reply->tokens(),
        ];
    }

    /**
     * Review first: never on its own. When confident: a clean check and not a sensitive topic.
     * Automatic: whenever the check found nothing blocking.
     *
     * @param  array{blocking: list<string>, warnings: list<string>}  $review
     */
    protected function mayApplyOnItsOwn(array $review, Article $article): bool
    {
        return match ($this->newsroom->mode()) {
            ReviewMode::Review => false,
            ReviewMode::Confidence => $review['blocking'] === [] && $review['warnings'] === [] && $this->confidence->sensitiveTopic($article->title) === null,
            ReviewMode::Auto => $review['blocking'] === [],
        };
    }

    /** @return array{min: int, max: int} words */
    protected function length(?ArticleType $type, int $words): array
    {
        if ($type !== null) {
            $range = $this->newsroom->length($type);

            return ['min' => min($range['min'], max(300, $words)), 'max' => max($range['max'], $words)];
        }

        // Articles people wrote: about as long as now, up to half again.
        return ['min' => max(300, (int) round($words * 0.9)), 'max' => max(800, (int) round($words * 1.5))];
    }

    protected function failed(Refresh $refresh, string $error, int $tokens): Refresh
    {
        $this->refreshes->update($refresh, ['status' => RefreshStatus::Failed, 'error' => Str::limit($error, 1000, ''), 'tokens' => $tokens]);

        return $refresh;
    }

    /**
     * The site's own links in the text ("/markets/fed-holds", "/topic/bitcoin"), kept by the cleaner.
     *
     * @return list<string>
     */
    protected static function internalPaths(string $html): array
    {
        preg_match_all('#href="(/[^"]*)"#i', $html, $m);

        return array_values(array_unique(array_map(static fn (string $p): string => rtrim(html_entity_decode($p), '/'), $m[1])));
    }

    /** @param  list<array{url: string, title: string, site: string}>  $sources */
    protected static function sourcesList(array $sources): string
    {
        $seen = [];
        $items = '';

        foreach ($sources as $source) {
            $url = (string) ($source['url'] ?? '');

            if ($url === '' || isset($seen[$url])) {
                continue;
            }

            $seen[$url] = true;
            $label = ($source['title'] ?? '') !== '' ? $source['title'].' — '.$source['site'] : (string) $source['site'];
            $items .= "\n<li><a href=\"".e($url).'" rel="nofollow noopener" target="_blank">'.e($label).'</a></li>';
        }

        return $items !== '' ? "\n<h2>Sources</h2>\n<ul>{$items}\n</ul>" : '';
    }
}
