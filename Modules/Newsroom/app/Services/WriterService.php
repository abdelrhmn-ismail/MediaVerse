<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Articles\Repositories\Contracts\TagRepositoryInterface;
use Modules\Articles\Services\ArticleService;
use Modules\Articles\Services\TagService;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Ai\NoAiAvailableException;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\ReviewMode;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Repositories\Contracts\HeadlineTestRepositoryInterface;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;
use Modules\Newsroom\Support\Headline;
use Modules\Newsroom\Support\HtmlCleaner;
use Throwable;

/**
 * Writes one article: research → write → quality gate (→ one revision) → Unsplash photo → saved by the site's desk
 * author. An article the revision did not fix is saved as a draft and its story is held for a person.
 * The writer gets the plan's type, angle and keywords, the site's style guide and a few of the
 * site's own articles to link to; it writes from the research notes only. Each step is logged as
 * an AI run; the story keeps the sources, the notes and what the check found.
 */
class WriterService
{
    /** Stories of the fast lane: a short breaking piece marked "Developing". */
    public const FAST_LANE = 'fast';

    /** Words of a fast-lane piece: short now, it grows with updates. */
    public const FAST_LENGTH = ['min' => 350, 'max' => 550];

    public const FAST_INSTRUCTIONS = 'This is breaking news: write a short, fast news piece. Lead with what happened, then what is confirmed and who says so, then what is not known yet. No speculation, no background padding.';

    /** Stories of the event calendar (EventService): a preview before the event, a news piece on the day. */
    public const PREVIEW_LANE = 'preview';

    public const RESULT_LANE = 'result';

    /** Articles built from the site's own data (DataDeskService). */
    public const DATA_LANE = 'data';

    public const PREVIEW_INSTRUCTIONS = 'This is a preview of a scheduled event that has not happened yet. Explain what the event is, when it is, what is expected (only forecasts the notes give, with who made them), why it matters for readers and what to watch. Never write as if the result is known.';

    public const RESULT_INSTRUCTIONS = 'The scheduled event has just happened. Lead with the outcome as the notes report it, compare it with what was expected when the notes say so, then the reaction and what comes next. If the notes do not report the outcome yet, say only what is confirmed.';

    /** Changes with every change to the writer's prompts; eval runs are compared per version (EvalService). */
    public const PROMPT_VERSION = '2026-12-09.2';

    /** Most of the site's own articles offered to the writer as links. */
    public const RELATED_LINKS = 8;

    public const DISCLAIMER = 'This article is for information only and is not financial advice. Do your own research before making any investment decision.';

    public function __construct(
        protected ResearchService $research,
        protected AiService $ai,
        protected NewsroomService $newsroom,
        protected ArticleService $articles,
        protected TagService $tagService,
        protected TagRepositoryInterface $tags,
        protected CategoryRepositoryInterface $categories,
        protected StoryRepositoryInterface $stories,
        protected ArticleRepositoryInterface $articleRepository,
        protected QualityGateService $gate,
        protected ImageService $images,
        protected ConfidenceService $confidence,
        protected TelegramService $telegram,
        protected LiveNumbersService $liveNumbers,
        protected ?HeadlineTestRepositoryInterface $headlineTests = null,
    ) {
    }

    /**
     * @param  list<string>  $links  source links (empty: the newsroom finds recent articles itself)
     * @return array{story: Story, article: Article|null, held: bool, words: int, tokens: int, models: list<string>, problems: list<string>, error: string|null}
     */
    public function writeFromTopic(string $topic, ArticleType $type, array $links = [], ?int $categoryId = null, string $instructions = '', ?int $adminUserId = null): array
    {
        /** @var Story $story */
        $story = $this->stories->create([
            'fingerprint' => sha1('manual|'.$topic.'|'.microtime(true)),
            'title' => Str::limit($topic, 250, ''),
            'source_name' => 'Editor',
            'found_at' => now(),
            'status' => StoryStatus::Writing,
            'type' => $type,
            'category_id' => $categoryId,
        ]);

        return $this->run($story, $topic, $type, $links, $categoryId, $instructions, $adminUserId, false, []);
    }

    /**
     * Writes a story found by discovery or planned for the day: its own items are the first
     * sources, then the feeds and GDELT fill up to the number of sources needed. The plan's
     * angle and keywords guide the writer.
     *
     * @return array{story: Story, article: Article|null, held: bool, words: int, tokens: int, models: list<string>, problems: list<string>, error: string|null}
     */
    public function writeStory(Story $story, ?ArticleType $type = null, ?int $adminUserId = null): array
    {
        $fast = $story->lane === self::FAST_LANE;
        $type = $fast ? ArticleType::News : ($type ?? $story->type ?? ArticleType::News);
        $links = array_values(array_unique(array_filter(array_column((array) $story->signals, 'url'), 'is_string')));
        $topic = trim($story->title.($story->angle ? ". Angle: {$story->angle}" : ''));

        $keywords = array_values(array_filter(array_map('strval', (array) ($story->keywords ?? []))));
        $planned = $story->plan_date !== null;

        $this->stories->update($story, ['status' => StoryStatus::Writing, 'type' => $type, 'error' => null]);

        $instructions = match ($story->lane) {
            self::FAST_LANE => self::FAST_INSTRUCTIONS,
            self::PREVIEW_LANE => self::PREVIEW_INSTRUCTIONS,
            self::RESULT_LANE => self::RESULT_INSTRUCTIONS,
            default => '',
        };

        return $this->run($story, $topic, $type, array_slice($links, 0, 8), $story->category_id, $instructions, $adminUserId, true, $keywords, $planned, $fast, $this->previewLink($story));
    }

    /**
     * The event's preview article, for the news piece on the day to link to (when it is live).
     *
     * @return list<array{title: string, path: string}>
     */
    protected function previewLink(Story $story): array
    {
        if ($story->lane !== self::RESULT_LANE || $story->event_id === null) {
            return [];
        }

        $preview = $this->stories->previewOfEvent((int) $story->event_id);
        $article = $preview?->article;

        return $article !== null && $article->isLive() ? [['title' => $article->title, 'path' => $article->url()]] : [];
    }

    /**
     * Research → write → quality gate (→ one revision) → saved.
     *
     * @param  list<string>  $links
     * @param  list<string>  $keywords  the plan's keywords
     * @param  bool  $planned  a story of the day's plan: it goes back to the plan when no AI answers, and is filed by the review mode
     * @param  list<array{title: string, path: string}>  $mustLink  site articles always offered as links (the event's preview)
     * @return array{story: Story, article: Article|null, held: bool, words: int, tokens: int, models: list<string>, problems: list<string>, error: string|null}
     */
    protected function run(Story $story, string $topic, ArticleType $type, array $links, ?int $categoryId, string $instructions, ?int $adminUserId, bool $searchMore, array $keywords, bool $planned = false, bool $fast = false, array $mustLink = []): array
    {
        $tokens = 0;
        $models = [];

        try {
            $research = $this->research->research($topic, $links, ['story_id' => $story->id], $searchMore);
            $tokens += $research['tokens'];
            $models = [...$models, ...$research['models']];

            $keywords = array_values(array_unique([...$keywords, ...array_map('strval', (array) ($research['notes']['keywords'] ?? []))]));
            $related = $this->relatedArticles($topic, $keywords);
            $related = array_values(array_slice(array_merge($mustLink, array_filter($related, static fn (array $r): bool => ! in_array($r['path'], array_column($mustLink, 'path'), true))), 0, self::RELATED_LINKS));

            $length = $fast ? self::FAST_LENGTH : $this->newsroom->length($type);
            $draft = $this->write($topic, $type, $research, $categoryId, $instructions, $story->id, $keywords, $related, $length);
            $tokens += $draft['tokens'];
            $models[] = $draft['model'];

            $except = $story->article_id !== null ? [(int) $story->article_id] : [];
            $review = $this->gate->review($draft, $research, $length, $story->id, $except);
            $tokens += $review['tokens'];
            $models = [...$models, ...$review['models']];

            // One automatic revision: the writer fixes everything the gate found, then the gate runs again.
            if ($review['blocking'] !== [] || $review['warnings'] !== []) {
                $draft = $this->revise($draft, [...$review['blocking'], ...$review['warnings']], $research['notes'], $length, $story->id, $related);
                $tokens += $draft['tokens'];
                $models[] = $draft['model'];

                $review = $this->gate->review($draft, $research, $length, $story->id, $except);
                $tokens += $review['tokens'];
                $models = [...$models, ...$review['models']];
            }

            // Still blocking after the revision: saved as a draft and held for a person, with the reasons.
            $held = $review['blocking'] !== [];

            // Five headlines scored against the article; the best one wins (no clickbait, only what the text says).
            $headlines = [];
            if (! $held && $this->newsroom->headlineOptions()) {
                $choice = $this->bestHeadline($draft, $keywords, $story->id);
                $draft['title'] = $choice['title'];
                $headlines = $choice['options'];
                $tokens += $choice['tokens'];
            }

            $image = $this->images->find($draft['title'], array_values(array_filter([$draft['image_query'] ?? '', $draft['focus_keyword'], ...$keywords, ...$draft['tags']])), $story->id);
            $tokens += $image['tokens'];
            $models = [...$models, ...array_filter([$image['model']])];
            $warnings = [...$review['warnings'], ...array_filter([$image['reason']])];
            $problems = [...$review['blocking'], ...$warnings];

            // How sure we are that it can go out without a person (shown in the review queue; decides in "when confident" mode).
            $assessment = $held ? null : $this->confidence->assess($review, $research['sources'], $draft['category_id'] ?? $categoryId, $type, $draft['title'], $keywords);
            $filing = $this->filing($story, $planned && ! $held, $assessment);
            $article = $this->save($draft, $research['sources'], $adminUserId, $image['image'], $filing, $fast);
            $onItsOwn = $planned && ! $held && $filing['status'] !== ArticleStatus::Pending;

            $this->stories->update($story, [
                'status' => $held ? StoryStatus::Held : StoryStatus::Done,
                'error' => $held ? Str::limit(implode(' ', $review['blocking']), 1000, '') : null,
                'confidence' => $assessment['score'] ?? null,
                'review_reasons' => $assessment['reasons'] ?? null,
                // Only articles filed by the review mode teach trust (ReviewService).
                'written_hash' => $planned && ! $held ? ReviewService::hash($article) : null,
                'review_outcome' => $onItsOwn ? 'auto' : null,
                'reviewed_at' => $onItsOwn ? now() : null,
                'article_id' => $article->id,
                'category_id' => $article->category_id,
                'summary' => Str::limit((string) ($research['notes']['summary'] ?? ''), 1000, ''),
                'keywords' => array_slice($keywords, 0, 10),
                'angle' => $story->angle ?: Str::limit((string) ($research['notes']['angle'] ?? ''), 250, ''),
                'sources' => array_map(static fn (array $s): array => ['url' => $s['url'], 'title' => $s['title'], 'site' => $s['site']], $research['sources']),
                'notes' => [
                    'facts' => $research['notes']['facts'] ?? [],
                    'problems' => $review['blocking'],
                    'warnings' => $warnings,
                    'models' => $models,
                    'tokens' => $tokens,
                    'skipped_links' => $research['skipped'],
                    'headlines' => $headlines,
                    // What the newsroom wrote, to learn from what editors change (ReviewService, StyleLearningService).
                    'draft' => ['title' => $article->title, 'body' => $article->body],
                ],
            ]);

            if ($fast) {
                $this->telegram->breaking($article);
            } elseif ($article->status === ArticleStatus::Pending) {
                $this->telegram->reviewRequest($article, $assessment['reasons'] ?? []);
            }

            return ['story' => $story, 'article' => $article, 'held' => $held, 'words' => $draft['words'], 'tokens' => $tokens, 'models' => $models, 'problems' => $problems, 'error' => null];
        } catch (Throwable $e) {
            $this->alert($e);

            // No AI answered (allowance used up, every model resting): a planned story waits for the next run.
            $status = $planned && $e instanceof NoAiAvailableException ? StoryStatus::Planned : StoryStatus::Failed;
            $this->stories->update($story, ['status' => $status, 'error' => Str::limit($e->getMessage(), 1000, '')]);

            return ['story' => $story, 'article' => null, 'held' => false, 'words' => 0, 'tokens' => $tokens, 'models' => $models, 'problems' => [], 'error' => $e->getMessage()];
        }
    }

    /**
     * @param  array{sources: list<array{url: string, title: string, site: string, text: string}>, notes: array<string, mixed>}  $research
     * @param  list<string>  $keywords
     * @param  list<array{title: string, path: string}>  $related  the site's own articles the writer may link to
     * @param  array{min: int, max: int}  $length  words
     * @return array{title: string, slug: string, excerpt: string, body: string, words: int, meta_title: string, meta_description: string, focus_keyword: string, image_query: string, tags: list<string>, category_id: int|null, model: string, tokens: int}
     */
    protected function write(string $topic, ArticleType $type, array $research, ?int $categoryId, string $instructions, int $storyId, array $keywords, array $related, array $length): array
    {
        $site = tenant();
        $niche = $site?->niche instanceof SiteNiche ? $site->niche->englishLabel() : 'news';

        $sources = '';
        foreach ($research['sources'] as $i => $source) {
            $sources .= '['.($i + 1)."] {$source['title']} ({$source['site']})\n";
        }

        $categories = $categoryId !== null ? '' : "\nCategories (choose the best one by id):\n".$this->categoryList();
        $style = trim($this->newsroom->styleGuide());
        $banned = $this->newsroom->bannedTopics();

        $system = 'You are a senior writer for '.($site?->name ?? 'a news site').", an English {$niche} news site. "
            .'You write clear, accurate, original articles for everyday readers, in American English. '
            .'Use ONLY the facts in the notes: never invent numbers, quotes, names or events, and do not copy sentences from the sources. '
            .'When the notes do not say something, do not guess (for example, do not add a weekday to a date unless the notes give it).'
            .($style !== '' ? "\n\nHouse style:\n{$style}" : '')
            .($banned !== [] ? "\n\nNever cover: ".implode(', ', $banned).'.' : '');

        $user = "Topic: {$topic}\n"
            .'Article type: '.$type->englishLabel().' ('.$type->englishPurpose().").\n"
            ."Length: {$length['min']} to {$length['max']} words.\n"
            .($instructions !== '' ? "Editor's instructions: {$instructions}\n" : '')
            .($keywords !== [] ? 'Search keywords to cover naturally (the first is the main one): '.implode(', ', array_slice($keywords, 0, 6)).".\n" : '')
            ."\nResearch notes:\n".json_encode($research['notes'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ."\n\nSources:\n{$sources}{$categories}".$this->relatedList($related)."\n\n"
            .'Return JSON: {"title": "headline, max 90 characters, no clickbait", "slug": "3 to 6 lower-case words with hyphens, with the main keyword", '
            .'"excerpt": "1-2 sentence summary, max 200 characters", '
            .'"body_html": "the article in HTML", '
            .'"meta_title": "max 60 characters", "meta_description": "max 155 characters", '
            .'"focus_keyword": "main search keyword", "image_query": "2 to 4 visual English words for a literal stock photo (no company, person or street names)", "tags": ["3 to 6 short tags"]'
            .($categoryId === null ? ', "category_id": 0' : '').'}. '
            .'body_html rules: start with <h2>Key points</h2> and a <ul> of 3-4 short points; then sections with <h2>/<h3> sub-headings and short <p> paragraphs; '
            ."Write at least {$length['min']} words: cover the background, the numbers and what it means for readers. "
            .'Use a <table> when comparing numbers. '
            .(in_array($type, [ArticleType::News, ArticleType::Analysis], true) ? 'Include a short <h2>What it means for you</h2> section (practical meaning for everyday readers, from the notes only, no advice to buy or sell). ' : '')
            .'When the notes hold quotes, use one or two of them word for word, with who said it and where. '.(in_array($type, [ArticleType::Explainer, ArticleType::Guide], true) ? 'end with <h2>FAQ</h2> (3-4 questions as <h3> with a short answer). ' : '')
            .($related !== [] ? 'Link 2 to 4 of the related site articles where they truly help the reader, as <a href="/their/path">descriptive anchor text</a> inside a sentence; never invent other site links. ' : '')
            .'Mention where facts come from in the text (for example "according to Reuters"). Do not add a sources list, a title or an h1: they are added separately. '
            .'Only these tags: h2, h3, p, ul, ol, li, strong, em, blockquote, table, thead, tbody, tr, th, td, a.';

        $result = $this->ai->json('write', $system, $user, $this->maxTokens($length), ['story_id' => $storyId]);

        return $this->draft($result, $categoryId ?? (int) ($result->data['category_id'] ?? 0), $related);
    }

    /**
     * Up to RELATED_LINKS live articles of the site that share the most words with the topic and
     * keywords, for internal links.
     *
     * @param  list<string>  $keywords
     * @return list<array{title: string, path: string}>
     */
    protected function relatedArticles(string $topic, array $keywords): array
    {
        $words = Headline::words($topic.' '.implode(' ', $keywords));

        if ($words === []) {
            return [];
        }

        return $this->articleRepository->liveWithTitleWords($words, 40)
            ->map(static fn (Article $article): array => [
                'title' => $article->title,
                'path' => $article->url(),
                'shared' => count(array_intersect($words, Headline::words($article->title))),
            ])
            ->filter(static fn (array $row): bool => $row['shared'] >= 2)
            ->sortByDesc('shared')
            ->take(self::RELATED_LINKS)
            ->map(static fn (array $row): array => ['title' => $row['title'], 'path' => $row['path']])
            ->values()
            ->all();
    }

    /** @param  list<array{title: string, path: string}>  $related */
    protected function relatedList(array $related): string
    {
        if ($related === []) {
            return '';
        }

        return "\n\nRelated articles on this site (for internal links):\n".implode("\n", array_map(static fn (array $r): string => "- {$r['title']}: {$r['path']}", $related));
    }

    /**
     * The writer fixes what the quality gate found (wrong facts, copied passages, too short, SEO,
     * readability), from the same notes.
     *
     * @param  array<string, mixed>  $draft
     * @param  list<string>  $problems
     * @param  array<string, mixed>  $notes
     * @param  array{min: int, max: int}  $length
     * @param  list<array{title: string, path: string}>  $related
     * @return array<string, mixed>
     */
    protected function revise(array $draft, array $problems, array $notes, array $length, int $storyId, array $related = []): array
    {
        $result = $this->ai->json(
            'revise',
            'You are a senior editor. You correct an article so that every fact matches the research notes exactly. Use ONLY the facts in the notes; never invent anything.',
            'Research notes: '.json_encode($notes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ."\n\nArticle title: {$draft['title']}\nArticle HTML:\n{$draft['body']}\n\n"
            ."Problems to fix:\n- ".implode("\n- ", $problems)."\n\n"
            ."Rewrite the article to fix every problem. Length: {$length['min']} to {$length['max']} words; if it is too short, add depth from the notes (context, numbers, what it means for readers), never filler. "
            .'Keep the structure (Key points list, h2/h3 sections), the links to the site\'s own articles and the same allowed tags. '
            .'Return JSON: {"title": "...", "excerpt": "...", "body_html": "...", "meta_title": "...", "meta_description": "...", "focus_keyword": "...", "tags": ["..."]}.',
            $this->maxTokens($length),
            ['story_id' => $storyId],
        );

        $revised = $this->draft($result, (int) ($draft['category_id'] ?? 0), $related);
        $revised['tags'] = $revised['tags'] ?: $draft['tags'];
        $revised['image_query'] = $revised['image_query'] ?: ($draft['image_query'] ?? '');
        $revised['slug'] = $draft['slug'];

        return $revised;
    }

    /** @param  array{min: int, max: int}  $length */
    protected function maxTokens(array $length): int
    {
        // Room for the article (about 1.4 tokens a word, in HTML) and for reasoning models' thinking.
        return min(12000, (int) ($length['max'] * 2.2) + 1500);
    }

    /**
     * The article fields from an AI answer.
     *
     * @param  list<array{title: string, path: string}>  $related
     * @return array{title: string, slug: string, excerpt: string, body: string, words: int, meta_title: string, meta_description: string, focus_keyword: string, image_query: string, tags: list<string>, category_id: int|null, model: string, tokens: int}
     */
    protected function draft(\Modules\Newsroom\Ai\AiResult $result, int $chosen, array $related = []): array
    {
        $data = $result->data;
        $body = HtmlCleaner::clean((string) ($data['body_html'] ?? ''), array_column($related, 'path'));

        if (HtmlCleaner::words($body) < 150 || trim((string) ($data['title'] ?? '')) === '') {
            throw new \RuntimeException('The AI answer had no usable article ('.$result->modelKey().'). Try again.');
        }

        return [
            'title' => Str::limit(trim(strip_tags((string) $data['title'])), 120, ''),
            'slug' => Str::limit(Str::slug((string) ($data['slug'] ?? '')), 80, ''),
            'excerpt' => Str::limit(trim(strip_tags((string) ($data['excerpt'] ?? ''))), 300, ''),
            'body' => $body,
            'words' => HtmlCleaner::words($body),
            'meta_title' => Str::limit(trim(strip_tags((string) ($data['meta_title'] ?? ''))), 70, ''),
            'meta_description' => Str::limit(trim(strip_tags((string) ($data['meta_description'] ?? ''))), 170, ''),
            'focus_keyword' => Str::limit(trim(strip_tags((string) ($data['focus_keyword'] ?? ''))), 100, ''),
            'image_query' => Str::limit(trim(strip_tags((string) ($data['image_query'] ?? ''))), 80, ''),
            'tags' => array_values(array_slice(array_filter(array_map(static fn (mixed $t): string => Str::limit(trim(strip_tags((string) $t)), 40, ''), (array) ($data['tags'] ?? []))), 0, 6)),
            'category_id' => $chosen > 0 && $this->categories->find($chosen) !== null ? $chosen : null,
            'model' => $result->modelKey(),
            'tokens' => $result->reply->tokens(),
        ];
    }

    /**
     * @param  array<string, mixed>  $draft
     * @param  list<array{url: string, title: string, site: string, text: string}>  $sources
     * @param  array{url: string, alt: string, caption: string, credit: string, credit_url: string}|null  $image  the Unsplash photo (hot-linked)
     * @param  array{status: ArticleStatus, published_at: \Carbon\CarbonInterface|null}|null  $filing  status and time (default: a draft)
     */
    protected function save(array $draft, array $sources, ?int $adminUserId, ?array $image = null, ?array $filing = null, bool $developing = false, bool $liveTable = true): Article
    {
        $body = $draft['body'];

        // Live prices of the markets the article names (finance sites with real prices).
        if ($liveTable) {
            $body .= $this->liveNumbers->table($body);
        }

        if (tenant()?->niche === SiteNiche::Business) {
            $body .= "\n<p><em>".e(self::DISCLAIMER).'</em></p>';
        }

        if ($sources !== []) {
            $body .= "\n<h2>Sources</h2>\n<ul>";
            foreach ($sources as $source) {
                $label = $source['title'] !== '' ? $source['title'].' — '.$source['site'] : $source['site'];
                $body .= "\n<li><a href=\"".e($source['url']).'" rel="nofollow noopener" target="_blank">'.e($label).'</a></li>';
            }
            $body .= "\n</ul>";
        }

        return $this->articles->create([
            'title' => $draft['title'],
            'slug' => $draft['slug'] ?? '',
            'excerpt' => $draft['excerpt'],
            'body' => $body,
            'status' => $filing['status'] ?? ArticleStatus::Draft,
            'published_at' => $filing['published_at'] ?? null,
            'category_id' => $draft['category_id'] ?? $this->categories->allActive()->first()?->id,
            'author_id' => $this->newsroom->deskAuthor()->id,
            'allow_comments' => true,
            'is_breaking' => $developing,
            'featured_image_url' => $image['url'] ?? null,
            'featured_image_alt' => $image['alt'] ?? null,
            'featured_image_caption' => $image['caption'] ?? null,
            'featured_image_credit' => $image['credit'] ?? null,
            'featured_image_credit_url' => $image['credit_url'] ?? null,
            'tags' => $this->tagIds($draft['tags']),
            'seo' => [
                'meta_title' => $draft['meta_title'],
                'meta_description' => $draft['meta_description'],
                'focus_keyword' => $draft['focus_keyword'],
            ],
        ], $adminUserId);
    }

    /**
     * The AI writes 5 headlines for the finished article and scores each (accurate to the text,
     * clear, the main keyword); the best one is used when it scores higher than the current one.
     * Any failure keeps the current headline.
     *
     * @param  array<string, mixed>  $draft
     * @param  list<string>  $keywords
     * @return array{title: string, options: list<array{title: string, score: int}>, tokens: int}
     */
    protected function bestHeadline(array $draft, array $keywords, int $storyId): array
    {
        // Headlines that won this site's tests (HeadlineTestService): what its readers click.
        $lessons = $this->headlineTests !== null ? HeadlineTestService::lessonLines($this->headlineTests->decidedWithWinner(6)) : [];

        try {
            $result = $this->ai->json(
                'headline',
                'You are a news editor. You write and score headlines: accurate to the article, clear, specific, no clickbait, no questions, no claims the text does not make.',
                "Current headline: {$draft['title']}
"
                .'Main keyword: '.($draft['focus_keyword'] ?: ($keywords[0] ?? ''))."
"
                .'Article: '.Str::limit(QualityGateService::text($draft['body']), 3000)."

"
                .($lessons !== [] ? "Headline tests on this site (what its readers clicked more):\n- ".implode("\n- ", $lessons)."\nLearn from the style, not the topics.\n\n" : '')
                .'Write 5 headlines (50 to 80 characters, normal headline capitalization with proper names capitalized, a number or strong verb where the text gives one; work the keyword in naturally, it need not come first) and score each from 1 to 10 '
                .'(10 = fully supported by the text, clear, has the keyword; be strict, use the whole scale). Also score the current headline. '
                .'Return JSON: {"current_score": 7, "headlines": [{"title": "...", "score": 8}]}.',
                700,
                ['story_id' => $storyId],
            );
        } catch (\Throwable) {
            return ['title' => $draft['title'], 'options' => [], 'tokens' => 0];
        }

        $options = collect((array) ($result->data['headlines'] ?? []))
            ->map(static fn (mixed $h): array => ['title' => Str::limit(trim(strip_tags((string) (is_array($h) ? ($h['title'] ?? '') : $h))), 120, ''), 'score' => (int) (is_array($h) ? ($h['score'] ?? 0) : 0)])
            ->filter(static fn (array $h): bool => mb_strlen($h['title']) >= 20)
            ->sortByDesc('score')
            ->values()
            ->all();

        $best = $options[0] ?? null;
        $title = $best !== null && $best['score'] > (int) ($result->data['current_score'] ?? 10) ? $best['title'] : $draft['title'];

        return ['title' => $title, 'options' => array_slice($options, 0, 5), 'tokens' => $result->reply->tokens()];
    }

    /**
     * Files an article built from the site's own data (DataDeskService): a photo, then the same
     * review mode as planned stories. In "when confident" mode it goes out on its own when the
     * number check passed and editors trust its category for news (data articles have no outside
     * sources, so the source rule does not apply).
     *
     * @param  array{title: string, slug: string, excerpt: string, body: string, words: int, meta_title: string, meta_description: string, focus_keyword: string, tags: list<string>, category_id: int|null}  $draft
     * @param  list<string>  $problems  numbers the check could not find in the data (held as a draft when not empty)
     * @param  array<string, mixed>  $notes
     */
    public function fileData(Story $story, array $draft, array $problems, array $notes, int $tokens, array $models): Article
    {
        $held = $problems !== [];
        $image = $this->images->find($draft['title'], [$draft['focus_keyword'], ...$draft['tags']], $story->id);
        $tokens += $image['tokens'];
        $models = [...$models, ...array_filter([$image['model']])];

        $assessment = null;

        if (! $held) {
            $trust = $this->confidence->trust($draft['category_id'], ArticleType::News);
            $reasons = $trust['trusted'] ? [] : ["Data articles in this category have not earned trust yet ({$trust['clean']} of {$trust['needed']} approved without changes)."];
            $assessment = ['publish' => $trust['trusted'], 'score' => $trust['trusted'] ? 100 : 75, 'reasons' => $reasons];
        }

        $filing = $this->filing($story, ! $held, $assessment);
        $article = $this->save($draft, [], null, $image['image'], $filing, false, false);
        $onItsOwn = ! $held && $filing['status'] !== ArticleStatus::Pending;

        $this->stories->update($story, [
            'status' => $held ? StoryStatus::Held : StoryStatus::Done,
            'error' => $held ? Str::limit(implode(' ', $problems), 1000, '') : null,
            'confidence' => $assessment['score'] ?? null,
            'review_reasons' => $assessment['reasons'] ?? null,
            'written_hash' => $held ? null : ReviewService::hash($article),
            'review_outcome' => $onItsOwn ? 'auto' : null,
            'reviewed_at' => $onItsOwn ? now() : null,
            'article_id' => $article->id,
            'category_id' => $article->category_id,
            'keywords' => array_slice([$draft['focus_keyword'], ...$draft['tags']], 0, 10),
            'notes' => [...$notes, 'problems' => $problems, 'warnings' => array_values(array_filter([$image['reason']])), 'models' => $models, 'tokens' => $tokens],
        ]);

        if ($article->status === ArticleStatus::Pending) {
            $this->telegram->reviewRequest($article, $assessment['reasons'] ?? []);
        }

        return $article;
    }

    /**
     * Where a written article goes. A planned story that passed the gate follows the site's review
     * mode: "Pending review" for an editor, or (full auto, or "when confident" and ConfidenceService
     * agrees) published at its planned time (scheduled when that is still ahead). Everything else
     * (held, Story ideas, Write with AI) is a draft.
     *
     * @param  array{publish: bool}|null  $assessment
     *
     * @return array{status: ArticleStatus, published_at: \Carbon\CarbonInterface|null}
     */
    protected function filing(Story $story, bool $followsMode, ?array $assessment = null): array
    {
        if (! $followsMode) {
            return ['status' => ArticleStatus::Draft, 'published_at' => null];
        }

        $mode = $this->newsroom->mode();

        if ($mode === ReviewMode::Review || ($mode === ReviewMode::Confidence && ! ($assessment['publish'] ?? false))) {
            return ['status' => ArticleStatus::Pending, 'published_at' => null];
        }

        $at = $story->publish_at;

        return ['status' => ArticleStatus::Published, 'published_at' => $at !== null && $at->isFuture() ? $at : now()];
    }

    /** Tells the owner on Telegram when no AI can write, or when writing fails again and again. */
    protected function alert(Throwable $e): void
    {
        $site = (string) (tenant('name') ?? 'a site');

        if ($e instanceof NoAiAvailableException) {
            $this->telegram->problem('ai', "No AI model can write right now ({$site}): the free allowance is used up or every model is resting. Planned stories wait for the next run.");

            return;
        }

        $key = 'newsroom-failures:'.tenant('id');
        Cache::add($key, 0, now()->addHour());

        if ((int) Cache::increment($key) >= 3) {
            $this->telegram->problem('failing:'.tenant('id'), "Writing keeps failing on {$site}: ".Str::limit($e->getMessage(), 200));
        }
    }

    /**
     * Ids of the tags with these names, creating the missing ones.
     *
     * @param  list<string>  $names
     * @return list<int>
     */
    protected function tagIds(array $names): array
    {
        $ids = [];

        foreach ($names as $name) {
            $slug = Str::slug($name);

            if ($slug === '') {
                continue;
            }

            $ids[] = ($this->tags->findBySlug($slug) ?? $this->tagService->create(['name' => $name, 'slug' => $slug]))->id;
        }

        return array_values(array_unique($ids));
    }

    /** @return array<int, string> active categories for a select: id => "Parent › Child" */
    public function categoryOptions(): array
    {
        return $this->categories->allActive()
            ->mapWithKeys(static fn ($category): array => [$category->id => $category->fullName()])
            ->all();
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Story> */
    public function recent(int $limit = 10): \Illuminate\Database\Eloquent\Collection
    {
        return $this->stories->latest($limit);
    }

    protected function categoryList(): string
    {
        return $this->categories->allActive()
            ->map(static fn ($category): string => $category->id.': '.$category->fullName())
            ->implode("\n");
    }
}
