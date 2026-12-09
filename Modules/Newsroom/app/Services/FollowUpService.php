<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Articles\Models\Article;
use Modules\Articles\Services\ArticleService;
use Modules\Newsroom\Enums\ReviewMode;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;
use Modules\Newsroom\Support\HtmlCleaner;
use Throwable;

/**
 * Corrections and updates: when a story the newsroom published keeps moving (discovery adds new
 * items to it), the AI reads the new reporting and proposes an update: a short "Updated" note and
 * one or two paragraphs with the new facts, plus anything in the article that is no longer right.
 * An editor applies or dismisses it (Today's plan); applying changes the article's modified date
 * and pings IndexNow through the usual article flow.
 *
 * "Developing" articles (the fast lane) are looked at more often, from one new item on, and in
 * full auto mode their updates are added at once: the story grows by itself.
 */
class FollowUpService
{
    /** Articles live for less than this are followed. */
    public const FOLLOW_HOURS = 48;

    /** Hours between two looks at the same story. */
    public const RECHECK_HOURS = 3;

    /** New items needed before the AI is asked. */
    public const MIN_NEW_ITEMS = 2;

    /** Minutes between two looks at a "Developing" article. */
    public const DEVELOPING_RECHECK_MINUTES = 20;

    public function __construct(
        protected StoryRepositoryInterface $stories,
        protected ResearchService $research,
        protected AiService $ai,
        protected ArticleService $articles,
        protected NewsroomService $newsroom,
    ) {
    }

    /**
     * Looks at up to $limit recently published stories with new items and stores an update
     * proposal where the AI finds something new.
     *
     * @param  bool  $developingOnly  only "Developing" articles (the fast lane's frequent run)
     * @return array{checked: int, proposed: int, applied: int}
     */
    public function proposeUpdates(int $limit = 3, ?CarbonImmutable $now = null, bool $developingOnly = false): array
    {
        $now ??= CarbonImmutable::now();
        $result = ['checked' => 0, 'proposed' => 0, 'applied' => 0];
        $auto = $this->newsroom->mode() === ReviewMode::Auto;

        foreach ($this->stories->publishedSince($now->subHours(self::FOLLOW_HOURS), 30) as $story) {
            if ($result['checked'] >= $limit) {
                break;
            }

            $developing = (bool) $story->article->is_breaking;

            if ($developingOnly && ! $developing) {
                continue;
            }

            $notes = (array) ($story->notes ?? []);
            $last = isset($notes['followed_up_at']) ? CarbonImmutable::parse($notes['followed_up_at']) : null;
            $wait = $developing ? $now->subMinutes(self::DEVELOPING_RECHECK_MINUTES) : $now->subHours(self::RECHECK_HOURS);

            if (isset($notes['update']) || ($last !== null && $last->gt($wait))) {
                continue;
            }

            $links = $this->newLinks($story, $story->article, $last);

            if (count($links) < ($developing ? 1 : self::MIN_NEW_ITEMS)) {
                continue;
            }

            $result['checked']++;
            $notes['followed_up_at'] = $now->toIso8601String();

            try {
                $proposal = $this->propose($story, $story->article, $links);
            } catch (Throwable $e) {
                $proposal = null;
                $notes['follow_up_error'] = Str::limit($e->getMessage(), 300, '');
            }

            if ($proposal !== null) {
                $notes['update'] = $proposal;
                $result['proposed']++;
            }

            $this->stories->update($story, ['notes' => $notes]);

            // A developing story grows by itself in full auto mode.
            if ($proposal !== null && $developing && $auto) {
                $this->apply($story);
                $result['applied']++;
            }
        }

        return $result;
    }

    /**
     * Adds the proposed update to the article: an "Updated" note at the top, an "Update" section
     * before the sources, and the new sources in the list.
     *
     * @throws ValidationException
     */
    public function apply(Story $story, ?int $adminUserId = null): Article
    {
        $notes = (array) ($story->notes ?? []);
        $update = $notes['update'] ?? null;
        $article = $story->article;

        if (! is_array($update) || $article === null) {
            throw ValidationException::withMessages(['update' => __('newsroom.errors.no_update')]);
        }

        $html = $article->bodyHtml();
        $date = now()->format('F j, Y, H:i').' UTC';
        $note = '<p><em><strong>Updated '.e($date).':</strong> '.e((string) $update['summary']).'</em></p>';
        $section = "\n<h2>Update</h2>\n".HtmlCleaner::clean((string) $update['html']);
        $items = implode('', array_map(
            static fn (array $s): string => "\n<li><a href=\"".e($s['url']).'" rel="nofollow noopener" target="_blank">'.e(trim($s['title'].' — '.$s['site'], ' —')).'</a></li>',
            (array) ($update['sources'] ?? []),
        ));

        if (str_contains($html, '<h2>Sources</h2>')) {
            $html = Str::replaceLast('<h2>Sources</h2>', $section."\n<h2>Sources</h2>", $html);
            $html = (string) preg_replace('#(<h2>Sources</h2>\s*<ul>)#', '$1'.str_replace(['\\', '$'], ['\\\\', '\\$'], $items), $html, 1);
        } else {
            $html .= $section;
        }

        $article = $this->articles->update($article, ['body' => $note."\n".$html], $adminUserId);

        unset($notes['update']);
        $notes['updates'] = [...(array) ($notes['updates'] ?? []), ['at' => now()->toIso8601String(), 'summary' => $update['summary']]];
        $this->stories->update($story, ['notes' => $notes]);

        return $article;
    }

    public function dismiss(Story $story): void
    {
        $notes = (array) ($story->notes ?? []);
        unset($notes['update']);

        $this->stories->update($story, ['notes' => $notes]);
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Story> */
    public function waiting(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->stories->withUpdateProposals();
    }

    /**
     * Links of the story's items that came out after the article (and after the last look) and
     * were not among its sources.
     *
     * @return list<string>
     */
    protected function newLinks(Story $story, Article $article, ?CarbonImmutable $since): array
    {
        $after = $since !== null && $since->gt($article->published_at) ? $since : CarbonImmutable::instance($article->published_at);
        $used = array_column((array) ($story->sources ?? []), 'url');
        $links = [];

        foreach ((array) ($story->signals ?? []) as $signal) {
            $url = $signal['url'] ?? null;
            $time = isset($signal['time']) ? CarbonImmutable::parse($signal['time']) : null;

            if (is_string($url) && $time !== null && $time->gt($after) && ! in_array($url, $used, true)) {
                $links[] = $url;
            }
        }

        return array_values(array_unique($links));
    }

    /**
     * @param  list<string>  $links
     * @return array{proposed_at: string, summary: string, html: string, outdated: list<string>, sources: list<array{url: string, title: string, site: string}>}|null
     */
    protected function propose(Story $story, Article $article, array $links): ?array
    {
        $research = $this->research->research($article->title, array_slice($links, 0, 4), ['story_id' => $story->id, 'article_id' => $article->id]);
        $facts = (array) (($story->notes ?? [])['facts'] ?? []);

        $result = $this->ai->json(
            'update',
            'You are a news editor who keeps published articles up to date. Use ONLY the facts in the new notes; never invent anything.',
            "Article: {$article->title}\nPublished: ".$article->published_at?->format('F j, Y H:i')." UTC\n"
            .'Facts the article was based on: '.json_encode($facts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n\n"
            .'New reporting since then: '.json_encode($research['notes'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n\n"
            .'Decide whether the new reporting adds or changes something readers must know (a new number, decision, outcome or correction). Repeats and opinions do not count. '
            .'Return JSON: {"changed": true or false, "summary": "one sentence: what is new", '
            .'"update_html": "one or two short <p> paragraphs with the new facts, saying where they come from", '
            .'"outdated": ["facts or statements in the article that are no longer right"]}.',
            1500,
            ['story_id' => $story->id, 'article_id' => $article->id],
        );

        $data = $result->data;
        $html = HtmlCleaner::clean((string) ($data['update_html'] ?? ''));

        if (! ($data['changed'] ?? false) || trim((string) ($data['summary'] ?? '')) === '' || HtmlCleaner::words($html) < 15) {
            return null;
        }

        return [
            'proposed_at' => now()->toIso8601String(),
            'summary' => Str::limit(trim(strip_tags((string) $data['summary'])), 300, ''),
            'html' => $html,
            'outdated' => array_values(array_filter(array_map(static fn (mixed $o): string => Str::limit(trim(is_scalar($o) ? (string) $o : ''), 300, ''), (array) ($data['outdated'] ?? [])))),
            'sources' => array_map(static fn (array $s): array => ['url' => $s['url'], 'title' => $s['title'], 'site' => $s['site']], $research['sources']),
        ];
    }
}
