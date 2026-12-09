<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;
use Modules\Sites\Services\SiteSettingsService;

/**
 * Learns from the editors: once a week the AI reads what editors changed in the newsroom's
 * drafts before approving them (EditDiff, kept on each story) and turns the changes that repeat
 * into short style rules ("always give the % change next to a price"). They are suggestions:
 * an editor adds the ones they want to the style guide in Settings › Newsroom.
 */
class StyleLearningService
{
    /** Edited articles read per run. */
    public const ARTICLES = 20;

    /** Fewest edited articles before rules are suggested (one edit is not a pattern). */
    public const MIN_ARTICLES = 3;

    public const MAX_RULES = 5;

    public function __construct(
        protected StoryRepositoryInterface $stories,
        protected AiService $ai,
        protected NewsroomService $newsroom,
        protected SiteSettingsService $settings,
    ) {
    }

    /** @return list<string> rules waiting for an editor */
    public function suggestions(): array
    {
        return array_values(array_filter(array_map('strval', (array) $this->settings->get('newsroom.style_suggestions', []))));
    }

    /**
     * Reads the edits of the last 30 days and saves up to MAX_RULES suggested rules. Returns them
     * (empty when there were too few edits or the AI found no pattern).
     *
     * @return list<string>
     */
    public function learn(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $edited = $this->stories->editedSince($now->subDays(30), self::ARTICLES);

        if ($edited->count() < self::MIN_ARTICLES) {
            return [];
        }

        $examples = $edited->map(function (Story $story, int $i): string {
            $lines = array_map(static fn (array $c): string => "  before: {$c['before']}\n  after: {$c['after']}", (array) ($story->notes['edits'] ?? []));

            return 'Article '.($i + 1).":\n".implode("\n", $lines);
        })->implode("\n\n");

        $guide = trim($this->newsroom->styleGuide());

        $result = $this->ai->json(
            'style',
            'You are a managing editor. You read the changes editors made to AI-written drafts and write short house style rules for the writer.',
            ($guide !== '' ? "Current style guide:\n{$guide}\n\n" : '')
            ."Changes editors made before publishing:\n{$examples}\n\n"
            .'Write up to '.self::MAX_RULES.' rules for changes that repeat in at least two articles (one-off fact fixes are not rules). '
            .'Each rule is one short imperative sentence the writer can follow, in English, not already in the style guide. '
            .'Return JSON: {"rules": ["..."]} (an empty list when nothing repeats).',
            700,
        );

        $rules = array_values(array_slice(array_filter(array_map(
            static fn (mixed $r): string => Str::limit(trim(strip_tags(is_scalar($r) ? (string) $r : '')), 200, ''),
            (array) ($result->data['rules'] ?? []),
        )), 0, self::MAX_RULES));

        $this->save(['style_suggestions' => $rules, 'style_learned_at' => $now->toIso8601String()]);

        return $rules;
    }

    /**
     * Adds these rules to the style guide (one per line) and drops them from the suggestions.
     *
     * @param  list<string>  $rules
     */
    public function apply(array $rules): int
    {
        $rules = array_values(array_intersect($this->suggestions(), $rules));

        if ($rules === []) {
            return 0;
        }

        $guide = rtrim($this->newsroom->styleGuide());
        $guide .= ($guide !== '' ? "\n" : '').implode("\n", array_map(static fn (string $r): string => '- '.$r, $rules));

        $this->save(['style_guide' => $guide, 'style_suggestions' => array_values(array_diff($this->suggestions(), $rules))]);

        return count($rules);
    }

    /** Drops every suggestion. */
    public function dismiss(): void
    {
        $this->save(['style_suggestions' => []]);
    }

    /** @param  array<string, mixed>  $values */
    protected function save(array $values): void
    {
        $this->settings->save(['newsroom' => array_merge((array) $this->settings->get('newsroom', []), $values)]);
    }
}
