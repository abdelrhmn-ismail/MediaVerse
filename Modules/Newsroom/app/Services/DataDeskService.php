<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Core\Enums\SiteNiche;
use Modules\Markets\Enums\MarketGroup;
use Modules\Markets\Models\MarketInstrument;
use Modules\Markets\Repositories\Contracts\MarketInstrumentRepositoryInterface;
use Modules\Markets\Services\MarketService;
use Modules\Newsroom\Ai\AiResult;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;
use Modules\Newsroom\Support\HtmlCleaner;
use Modules\Sites\Services\SiteSettingsService;
use Throwable;

/**
 * Articles built from the site's own numbers (Markets prices), switched on per site in
 * Settings › Newsroom › Data articles:
 * - "market_close": US market close report on weekdays, with the biggest movers;
 * - "crypto_daily": the day in crypto, every day.
 *
 * The table of figures is built here from the data. The AI only writes the text around it, from
 * the same figures, and every number it writes is checked against them: a number that is not in
 * the data gets one revision, then the article is held as a draft. One article per report and day
 * (its story fingerprint); filed by the site's review mode like planned stories.
 * Demo prices are never published: with the demo provider a report is saved as a draft (trials only).
 */
class DataDeskService
{
    /**
     * Each report: the instrument groups it covers, the days and the earliest time (UTC) it is
     * written, the category slugs that fit (first one the site has), and what the AI is asked for.
     *
     * @var array<string, array{groups: list<MarketGroup>, weekdays: bool, after: string, categories: list<string>, subject: string, needs_today: list<MarketGroup>}>
     */
    public const REPORTS = [
        'market_close' => [
            'groups' => [MarketGroup::Indices, MarketGroup::Stocks, MarketGroup::Commodities, MarketGroup::Currencies, MarketGroup::Crypto],
            'weekdays' => true,
            // The New York close is 21:00 UTC in winter and 20:00 in summer; quotes settle a few minutes later.
            'after' => '21:20',
            'categories' => ['markets', 'stocks', 'indices'],
            'subject' => 'the US stock market close today (stock market today)',
            // Indices must have a quote from today: no report on market holidays.
            'needs_today' => [MarketGroup::Indices],
        ],
        'crypto_daily' => [
            'groups' => [MarketGroup::Crypto],
            'weekdays' => false,
            'after' => '13:00',
            'categories' => ['crypto', 'bitcoin'],
            'subject' => 'the crypto market today (crypto prices today)',
            'needs_today' => [MarketGroup::Crypto],
        ],
    ];

    /** Fewest priced instruments a report needs. */
    public const MIN_ITEMS = 2;

    /** Biggest movers listed (up and down each). */
    public const MOVERS = 3;

    public const LENGTH = ['min' => 300, 'max' => 550];

    public function __construct(
        protected MarketService $markets,
        protected MarketInstrumentRepositoryInterface $instruments,
        protected StoryRepositoryInterface $stories,
        protected CategoryRepositoryInterface $categories,
        protected AiService $ai,
        protected WriterService $writer,
        protected SiteSettingsService $settings,
    ) {
    }

    /** @return list<string> the reports this site writes */
    public function reports(): array
    {
        return array_values(array_intersect(array_keys(self::REPORTS), (array) $this->settings->get('newsroom.data_articles', [])));
    }

    /**
     * Writes every switched-on report that is due and not written today.
     *
     * @param  list<string>|null  $only  report keys (null: the site's switched-on reports)
     * @return array{written: list<string>, skipped: array<string, string>, failed: array<string, string>}
     */
    public function run(?CarbonImmutable $now = null, ?array $only = null, bool $force = false): array
    {
        $now ??= CarbonImmutable::now('UTC');
        $result = ['written' => [], 'skipped' => [], 'failed' => []];

        if (! $this->markets->isEnabled()) {
            $result['skipped']['all'] = 'Markets are off on this site.';

            return $result;
        }

        $refreshed = false;

        foreach ($only ?? $this->reports() as $key) {
            if (! isset(self::REPORTS[$key])) {
                continue;
            }

            $report = self::REPORTS[$key];
            $fingerprint = sha1("data|{$key}|".$now->toDateString());

            $why = match (true) {
                $this->stories->findByFingerprint($fingerprint) !== null => 'Already written today.',
                $force => null,
                $report['weekdays'] && $now->isWeekend() => 'Not on weekends.',
                $now->format('H:i') < $report['after'] => 'Written after '.$report['after'].' UTC.',
                default => null,
            };

            if ($why !== null) {
                $result['skipped'][$key] = $why;

                continue;
            }

            // Fresh prices once per run, right before the first report.
            if (! $refreshed) {
                $this->markets->refresh();
                $refreshed = true;
            }

            try {
                $article = $this->write($key, $fingerprint, $now, $force);
                $article === null
                    ? $result['skipped'][$key] = 'Not enough fresh prices (market holiday, or the prices are not updated).'
                    : $result['written'][] = $article->title;
            } catch (Throwable $e) {
                $result['failed'][$key] = Str::limit($e->getMessage(), 300);
            }
        }

        return $result;
    }

    /** One report: null when the data is not good enough today. */
    protected function write(string $key, string $fingerprint, CarbonImmutable $now, bool $force): ?Article
    {
        $report = self::REPORTS[$key];
        $items = $this->items($report['groups']);

        $fresh = $items->filter(fn (MarketInstrument $i): bool => in_array($i->group, $report['needs_today'], true) && $i->quoted_at !== null && $i->quoted_at->isSameDay($now));

        if ($items->count() < self::MIN_ITEMS || ($fresh->isEmpty() && ! $force)) {
            return null;
        }

        $data = $this->data($items);
        $categoryId = $this->category($report['categories']);

        /** @var Story $story */
        $story = $this->stories->create([
            'fingerprint' => $fingerprint,
            'title' => Str::limit(ucfirst($report['subject']).' — '.$now->format('F j, Y'), 250, ''),
            'source_name' => 'Site data',
            'found_at' => now(),
            'status' => StoryStatus::Writing,
            'type' => ArticleType::News,
            'lane' => WriterService::DATA_LANE,
            'category_id' => $categoryId,
            'plan_date' => $now->toDateString(),
            'publish_at' => now(),
            'score' => 70,
        ]);

        try {
            $result = $this->ask($report['subject'], $data, $now, $story->id);
            $tokens = $result->reply->tokens();
            $models = [$result->modelKey()];
            $draft = $this->draft($result->data);
            $wrong = $this->unknownNumbers($draft, $data, $now);

            if ($wrong !== []) {
                $result = $this->ask($report['subject'], $data, $now, $story->id, $draft, $wrong);
                $tokens += $result->reply->tokens();
                $models[] = $result->modelKey();
                $draft = $this->draft($result->data);
                $wrong = $this->unknownNumbers($draft, $data, $now);
            }
        } catch (Throwable $e) {
            $this->stories->update($story, ['status' => StoryStatus::Failed, 'error' => Str::limit($e->getMessage(), 1000, '')]);

            throw $e;
        }

        $problems = array_map(static fn (string $n): string => "The number {$n} is not in the data.", $wrong);

        if ($this->markets->isDemo()) {
            $problems[] = 'Demo prices: a trial article, never published.';
        }

        $draft['body'] = $this->body($draft['body'], $data, $now);
        $draft['category_id'] = $categoryId;

        return $this->writer->fileData($story, $draft, $problems, ['data' => $data], $tokens, $models);
    }

    /**
     * The AI writes the text from the figures only (and fixes the numbers it got wrong).
     *
     * @param  array{rows: list<array<string, mixed>>, up: list<string>, down: list<string>}  $data
     * @param  array<string, mixed>|null  $previous
     * @param  list<string>  $wrong
     */
    protected function ask(string $subject, array $data, CarbonImmutable $now, int $storyId, ?array $previous = null, array $wrong = []): AiResult
    {
        $site = tenant();
        $niche = $site?->niche instanceof SiteNiche ? $site->niche->englishLabel() : 'news';
        $length = self::LENGTH;

        $system = 'You are a markets reporter for '.($site?->name ?? 'a news site').", an English {$niche} news site. "
            .'You write short, clear market reports in American English from a table of prices. '
            .'Use ONLY the figures given: never invent a number, a reason for a move, a quote, a company event or a forecast. '
            .'Describe what the numbers show (which rose, which fell, by how much, the biggest movers); do not explain why. '
            .'For a currency pair, say the pair rose or fell (for example "EUR/USD fell to 1.0521"); do not say which currency strengthened.';

        $user = "Write a report on {$subject}, ".$now->format('l, F j, Y').".\n"
            ."Length: {$length['min']} to {$length['max']} words.\n"
            ."Figures (price, change, change in percent against the previous close):\n".json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ."\n\nReturn JSON: {\"title\": \"headline with the main move, max 90 characters\", \"slug\": \"3 to 6 lower-case words with hyphens\", "
            .'"excerpt": "1-2 sentences, max 200 characters", "body_html": "the article in HTML", '
            .'"meta_title": "max 60 characters", "meta_description": "max 155 characters", "focus_keyword": "main search keyword", "tags": ["3 to 5 short tags"]}. '
            .'body_html: start with <h2>Key points</h2> and a <ul> of 3 short points, then 2 or 3 short sections with <h2> sub-headings and <p> paragraphs. '
            .'Write numbers exactly as given (you may round a percent to one decimal). Do not add a table: the full table is added below the text. '
            .'Only these tags: h2, h3, p, ul, li, strong, em.';

        if ($previous !== null) {
            $user .= "\n\nYour last version used numbers that are not in the figures: ".implode(', ', $wrong)
                .'. Rewrite it with only the given figures.'."\nLast version:\n".$previous['body'];
        }

        return $this->ai->json('write', $system, $user, 3500, ['story_id' => $storyId]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{title: string, slug: string, excerpt: string, body: string, words: int, meta_title: string, meta_description: string, focus_keyword: string, tags: list<string>, category_id: int|null}
     */
    protected function draft(array $data): array
    {
        $body = HtmlCleaner::clean((string) ($data['body_html'] ?? ''), []);

        if (HtmlCleaner::words($body) < 120 || trim((string) ($data['title'] ?? '')) === '') {
            throw new \RuntimeException('The AI answer had no usable report. Try again.');
        }

        $text = static fn (mixed $value, int $max): string => Str::limit(trim(strip_tags((string) $value)), $max, '');

        return [
            'title' => $text($data['title'], 120),
            'slug' => Str::limit(Str::slug((string) ($data['slug'] ?? '')), 80, ''),
            'excerpt' => $text($data['excerpt'] ?? '', 300),
            'body' => $body,
            'words' => HtmlCleaner::words($body),
            'meta_title' => $text($data['meta_title'] ?? '', 70),
            'meta_description' => $text($data['meta_description'] ?? '', 170),
            'focus_keyword' => $text($data['focus_keyword'] ?? '', 100),
            'tags' => array_values(array_slice(array_filter(array_map(static fn (mixed $t): string => Str::limit(trim(strip_tags((string) $t)), 40, ''), (array) ($data['tags'] ?? []))), 0, 5)),
            'category_id' => null,
        ];
    }

    /**
     * Numbers in the AI text that are not in the data. Allowed: every figure as given, without its
     * sign or thousands separators, a percent rounded to 0 or 1 decimal, a price rounded to a whole
     * number, the date's day and year, and small counts (up to 20).
     *
     * @param  array{title: string, excerpt: string, body: string}  $draft
     * @param  array{rows: list<array<string, mixed>>}  $data
     * @return list<string>
     */
    public function unknownNumbers(array $draft, array $data, CarbonImmutable $now): array
    {
        $allowed = [(float) $now->day, (float) $now->year];

        foreach ($data['rows'] as $row) {
            // Numbers in names ("S&P 500", "EUR/USD") are not figures.
            preg_match_all('/\d+(?:\.\d+)?/', $row['name'].' '.$row['symbol'], $inName);
            array_push($allowed, ...array_map('floatval', $inName[0]));

            foreach (['price', 'change', 'change_percent'] as $field) {
                if ($row[$field] === null) {
                    continue;
                }

                $value = abs((float) str_replace([',', '+', '%'], '', (string) $row[$field]));
                $allowed[] = $value;
                $allowed[] = round($value, 1);
                $allowed[] = round($value);
            }
        }

        $text = html_entity_decode(strip_tags($draft['title'].' '.$draft['excerpt'].' '.$draft['body']));
        preg_match_all('/\d[\d,]*(?:\.\d+)?/', $text, $matches);
        $wrong = [];

        foreach (array_unique($matches[0]) as $number) {
            $value = (float) str_replace(',', '', $number);

            if ($value <= 20 && floor($value) === $value) {
                continue;
            }

            $known = array_filter($allowed, static fn (float $a): bool => abs($a - $value) < 0.0001);

            if ($known === []) {
                $wrong[] = $number;
            }
        }

        return array_values($wrong);
    }

    /**
     * The AI text, then the table built from the data and where the prices come from.
     *
     * @param  array{rows: list<array<string, mixed>>, up: list<string>, down: list<string>}  $data
     */
    protected function body(string $text, array $data, CarbonImmutable $now): string
    {
        $table = "\n<h2>The numbers</h2>\n<table>\n<thead><tr><th>Market</th><th>Price</th><th>Change</th><th>Change %</th></tr></thead>\n<tbody>";

        foreach ($data['rows'] as $row) {
            $table .= "\n<tr><td>".e($row['name']).'</td><td>'.e((string) $row['price']).'</td><td>'.e((string) ($row['change'] ?? '–')).'</td><td>'.e((string) ($row['change_percent'] ?? '–')).'</td></tr>';
        }

        $table .= "\n</tbody>\n</table>";
        $table .= "\n<p><em>Prices from ".e($this->markets->providerName()).' as of '.e($now->format('F j, Y, H:i')).' UTC; changes against the previous close.</em></p>';

        return $text.$table;
    }

    /**
     * The figures the AI and the table use: one row per priced instrument, and the biggest movers.
     *
     * @param  \Illuminate\Support\Collection<int, MarketInstrument>  $items
     * @return array{rows: list<array{name: string, symbol: string, group: string, price: string, change: string|null, change_percent: string|null}>, up: list<string>, down: list<string>}
     */
    protected function data(\Illuminate\Support\Collection $items): array
    {
        $rows = $items->map(function (MarketInstrument $instrument): array {
            $item = $this->markets->item($instrument);

            return [
                'name' => $item['name'],
                'symbol' => $item['symbol'],
                'group' => $instrument->group->englishLabel(),
                'price' => (string) $item['price'],
                'change' => $item['change'],
                'change_percent' => $item['changePercent'],
            ];
        })->values()->all();

        $moved = $items->filter(static fn (MarketInstrument $i): bool => $i->change_percent !== null);

        return [
            'rows' => $rows,
            'up' => $moved->filter(static fn (MarketInstrument $i): bool => $i->change_percent > 0)->sortByDesc('change_percent')->take(self::MOVERS)->pluck('name')->values()->all(),
            'down' => $moved->filter(static fn (MarketInstrument $i): bool => $i->change_percent < 0)->sortBy('change_percent')->take(self::MOVERS)->pluck('name')->values()->all(),
        ];
    }

    /**
     * Active, priced instruments of these groups, in display order.
     *
     * @param  list<MarketGroup>  $groups
     * @return \Illuminate\Support\Collection<int, MarketInstrument>
     */
    protected function items(array $groups): \Illuminate\Support\Collection
    {
        return $this->instruments->activeInOrder()
            ->filter(static fn (MarketInstrument $i): bool => in_array($i->group, $groups, true) && $i->hasQuote())
            ->values()
            ->toBase();
    }

    /** @param  list<string>  $slugs */
    protected function category(array $slugs): ?int
    {
        foreach ($slugs as $slug) {
            $category = $this->categories->findBySlug($slug);

            if ($category !== null && $category->is_active) {
                return $category->id;
            }
        }

        return null;
    }
}
