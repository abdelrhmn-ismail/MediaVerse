<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Markets\Enums\MarketGroup;
use Modules\Markets\Models\MarketInstrument;
use Modules\Markets\Repositories\Contracts\MarketInstrumentRepositoryInterface;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\EventKind;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Event;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Repositories\Contracts\EventRepositoryInterface;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;
use Modules\Sites\Services\SiteSettingsService;
use Throwable;

/**
 * The site's event calendar. Events are added by editors (Newsroom › Event calendar) or read from
 * the free calendars switched on in Settings › Newsroom (FRED reports, Finnhub earnings of the
 * site's stocks). For each event the newsroom plans:
 * - a preview, published about a day before (written like any planned story, from fresh research);
 * - a news piece on the day, published about 90 minutes after it starts, linking to the preview.
 * Both are filed by the site's review mode and count in the day's plan.
 */
class EventService
{
    /** How far ahead the calendars are read. */
    public const IMPORT_DAYS = 30;

    /** A preview is planned once the event is this close... */
    public const PREVIEW_WITHIN_HOURS = 48;

    /** ...and published this long before it (never sooner than PLAN_LEAD from now). */
    public const PREVIEW_BEFORE_HOURS = 24;

    /** No preview when the event is closer than this: it would come too late. */
    public const PREVIEW_MIN_HOURS = 3;

    /** The news piece on the day goes out this long after the event starts. */
    public const RESULT_AFTER_MINUTES = 90;

    /** Planned stories never publish sooner than this from now (time to write). */
    public const PLAN_LEAD_MINUTES = 30;

    /** Free calendars a site can switch on (Settings › Newsroom). */
    public const FEEDS = ['fred', 'finnhub'];

    public function __construct(
        protected EventRepositoryInterface $events,
        protected StoryRepositoryInterface $stories,
        protected CategoryRepositoryInterface $categories,
        protected MarketInstrumentRepositoryInterface $instruments,
        protected EventFeedService $feeds,
        protected SiteSettingsService $settings,
        protected NewsroomService $newsroom,
    ) {
    }

    /** @return list<string> the calendars this site reads */
    public function feeds(): array
    {
        return array_values(array_intersect(self::FEEDS, (array) $this->settings->get('newsroom.event_feeds', [])));
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): Event
    {
        /** @var Event $event */
        $event = $this->events->create($this->validated($input) + ['source' => 'manual']);

        return $event;
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function update(Event $event, array $input): Event
    {
        /** @var Event $event */
        $event = $this->events->update($event, $this->validated($input));

        return $event;
    }

    /** Removes the event; stories already planned for it stay on the plan. */
    public function delete(Event $event): void
    {
        $this->events->delete($event);
    }

    /**
     * Reads the switched-on calendars for the next IMPORT_DAYS and saves new events. An event
     * read before is updated (a moved date) until something was planned for it.
     *
     * @return array{added: int, updated: int, errors: list<string>}
     */
    public function import(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $until = $now->addDays(self::IMPORT_DAYS);
        $result = ['added' => 0, 'updated' => 0, 'errors' => []];
        $found = [];

        foreach ($this->feeds() as $feed) {
            try {
                $found = [...$found, ...match ($feed) {
                    'fred' => filled(config('newsroom.events.fred_key')) ? $this->feeds->fred((string) config('newsroom.events.fred_key'), $now, $until) : [],
                    'finnhub' => filled(config('newsroom.events.finnhub_key')) ? $this->feeds->earnings((string) config('newsroom.events.finnhub_key'), $this->stocks(), $now, $until) : [],
                }];
            } catch (Throwable $e) {
                $result['errors'][] = $e->getMessage();
                Log::warning('Newsroom events: '.$e->getMessage().' (site '.tenant('id').')');
            }
        }

        foreach ($found as $row) {
            $event = $this->events->findByExternalId($row['external_id']);

            if ($event === null) {
                $this->events->create($row + ['write_preview' => true, 'write_result' => true]);
                $result['added']++;
            } elseif ($event->preview_story_id === null && $event->result_story_id === null && ! $event->starts_at->equalTo($row['starts_at'])) {
                $this->events->update($event, ['starts_at' => $row['starts_at'], 'title' => $row['title'], 'details' => $row['details']]);
                $result['updated']++;
            }
        }

        return $result;
    }

    /**
     * Plans previews of events in the next PREVIEW_WITHIN_HOURS and news pieces of events that
     * start now. Returns the stories planned.
     *
     * @return array{previews: int, results: int, titles: list<string>}
     */
    public function plan(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $earliest = $now->addMinutes(self::PLAN_LEAD_MINUTES);
        $result = ['previews' => 0, 'results' => 0, 'titles' => []];

        foreach ($this->events->needingPreview($now->addHours(self::PREVIEW_MIN_HOURS), $now->addHours(self::PREVIEW_WITHIN_HOURS)) as $event) {
            $at = $this->inPublishingHours(CarbonImmutable::instance($event->starts_at)->subHours(self::PREVIEW_BEFORE_HOURS));
            $story = $this->planStory($event, WriterService::PREVIEW_LANE, $at->lt($earliest) ? $earliest : $at);
            $this->events->update($event, ['preview_story_id' => $story->id]);
            $result['previews']++;
            $result['titles'][] = $story->title;
        }

        // Events that start in the next PLAN_LEAD minutes or started in the last 6 hours.
        foreach ($this->events->needingResult($now->subHours(6), $earliest) as $event) {
            $at = CarbonImmutable::instance($event->starts_at)->addMinutes(self::RESULT_AFTER_MINUTES);
            $story = $this->planStory($event, WriterService::RESULT_LANE, $at->lt($earliest) ? $earliest : $at);
            $this->events->update($event, ['result_story_id' => $story->id]);
            $result['results']++;
            $result['titles'][] = $story->title;
        }

        return $result;
    }

    /** Editor: plan the preview now (published in PLAN_LEAD minutes). */
    public function previewNow(Event $event, ?CarbonImmutable $now = null): Story
    {
        $now ??= CarbonImmutable::now();

        if ($event->preview_story_id !== null) {
            throw ValidationException::withMessages(['event' => __('newsroom.errors.preview_planned')]);
        }

        if ($event->starts_at->isPast()) {
            throw ValidationException::withMessages(['event' => __('newsroom.errors.event_started')]);
        }

        $story = $this->planStory($event, WriterService::PREVIEW_LANE, $now->addMinutes(self::PLAN_LEAD_MINUTES));
        $this->events->update($event, ['preview_story_id' => $story->id]);

        return $story;
    }

    /**
     * A preview time moved into the site's publishing hours: before them it goes out at the start
     * of that day's hours, after them an hour before they end (still before the event).
     */
    protected function inPublishingHours(CarbonImmutable $at): CarbonImmutable
    {
        $hours = $this->newsroom->publishingHours();
        $time = $at->format('H:i');

        if (preg_match('/^\d{1,2}:\d{2}$/', $hours['from']) === 1 && $time < str_pad($hours['from'], 5, '0', STR_PAD_LEFT)) {
            [$h, $m] = array_map('intval', explode(':', $hours['from']));

            return $at->setTime($h, $m);
        }

        if (preg_match('/^\d{1,2}:\d{2}$/', $hours['until']) === 1 && $time > str_pad($hours['until'], 5, '0', STR_PAD_LEFT)) {
            [$h, $m] = array_map('intval', explode(':', $hours['until']));

            return $at->setTime($h, $m)->subHour();
        }

        return $at;
    }

    /** A planned story for the event: the newsroom writes it about an hour before $publishAt. */
    protected function planStory(Event $event, string $lane, CarbonImmutable $publishAt): Story
    {
        $preview = $lane === WriterService::PREVIEW_LANE;
        $day = CarbonImmutable::instance($event->starts_at)->format('F j, Y');
        $fingerprint = sha1("event|{$event->id}|{$lane}");

        $existing = $this->stories->findByFingerprint($fingerprint);
        if ($existing !== null) {
            return $existing;
        }

        /** @var Story $story */
        $story = $this->stories->create([
            'fingerprint' => $fingerprint,
            'title' => Str::limit(($preview ? 'What to expect from the ' : '').$event->title.($preview ? ' on '.$day : ' ('.$day.')'), 250, ''),
            'source_name' => 'Event calendar',
            'found_at' => now(),
            'status' => StoryStatus::Planned,
            'type' => ArticleType::News,
            'lane' => $lane,
            'event_id' => $event->id,
            'angle' => Str::limit(trim(($preview ? 'Preview of a scheduled event on '.$day.'. ' : 'Scheduled event on '.$day.'. ').(string) $event->details), 500, ''),
            'keywords' => array_values(array_slice((array) $event->keywords, 0, 6)),
            'category_id' => $this->category($event->kind),
            'plan_date' => $publishAt->toDateString(),
            'publish_at' => $publishAt,
            'score' => 80,
        ]);

        return $story;
    }

    /** The first active category of the site that fits the kind (null: the writer picks). */
    protected function category(EventKind $kind): ?int
    {
        foreach ($kind->categorySlugs() as $slug) {
            $category = $this->categories->findBySlug($slug);

            if ($category !== null && $category->is_active) {
                return $category->id;
            }
        }

        return null;
    }

    /** @return array<string, string> symbol => name of the site's active stock instruments */
    protected function stocks(): array
    {
        return $this->instruments->activeInOrder()
            ->filter(static fn (MarketInstrument $i): bool => $i->group === MarketGroup::Stocks)
            ->mapWithKeys(static fn (MarketInstrument $i): array => [$i->symbol => $i->name])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{title: string, kind: EventKind, starts_at: CarbonImmutable, details: string|null, keywords: list<string>, write_preview: bool, write_result: bool}
     *
     * @throws ValidationException
     */
    protected function validated(array $input): array
    {
        $kind = $input['kind'] ?? null;
        $data = [
            'title' => trim((string) ($input['title'] ?? '')),
            'kind' => $kind instanceof EventKind ? $kind->value : (string) $kind,
            'starts_at' => $input['starts_at'] ?? null,
            'details' => filled($input['details'] ?? null) ? trim((string) $input['details']) : null,
            'keywords' => array_values(array_filter(array_map(static fn ($k): string => Str::limit(trim((string) $k), 60, ''), (array) ($input['keywords'] ?? [])))),
            'write_preview' => (bool) ($input['write_preview'] ?? true),
            'write_result' => (bool) ($input['write_result'] ?? true),
        ];

        Validator::make($data, [
            'title' => ['required', 'string', 'max:200'],
            'kind' => ['required', Rule::enum(EventKind::class)],
            'starts_at' => ['required', 'date'],
            'details' => ['nullable', 'string', 'max:2000'],
            'keywords' => ['array', 'max:6'],
        ])->validate();

        $data['kind'] = EventKind::from($data['kind']);
        $data['starts_at'] = CarbonImmutable::parse($data['starts_at']);

        return $data;
    }
}
