<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Widgets;

use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Validation\ValidationException;
use Modules\Newsroom\Filament\Pages\ReviewQueue;
use Modules\Newsroom\Services\BriefService;
use Modules\Newsroom\Services\NewsroomService;

/** Selected site: the morning brief at the top of the dashboard, with its buttons. */
class BriefWidget extends Widget
{
    protected static bool $isDiscovered = false;

    protected static ?int $sort = -10;

    protected string $view = 'newsroom::filament.widgets.brief';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return tenancy()->initialized && (app(NewsroomService::class)->briefEnabled() || app(BriefService::class)->latest() !== null);
    }

    public function act(int $index): void
    {
        $brief = app(BriefService::class)->latest();

        if ($brief === null || ! $this->canAct()) {
            return;
        }

        try {
            $r = app(BriefService::class)->act($brief, $index, auth()->id());
        } catch (ValidationException $e) {
            Notification::make()->danger()->title((string) collect($e->errors())->flatten()->first())->send();

            return;
        }

        Notification::make()->success()->title($r['kind'] === 'refreshes'
            ? __('newsroom.brief.applied', ['count' => $r['applied'], 'failed' => $r['failed']])
            : __('newsroom.brief.planned', ['title' => $r['title'], 'time' => $r['time']]))->send();
    }

    /** Makes the brief about yesterday now (it is made each morning at 07:10). */
    public function writeNow(): void
    {
        if (! $this->canAct()) {
            return;
        }

        app(BriefService::class)->build();
        Notification::make()->success()->title(__('newsroom.brief.made'))->send();
    }

    protected function canAct(): bool
    {
        return (bool) auth()->user()?->canPublish();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $brief = app(BriefService::class)->latest();

        return [
            'brief' => $brief,
            'canAct' => $this->canAct(),
            'reviewUrl' => ReviewQueue::getUrl(),
            'parts' => $brief === null ? [] : array_filter([
                ['title' => __('newsroom.brief.happened'), 'color' => '#6366f1', 'lines' => (array) $brief->happened],
                ['title' => __('newsroom.brief.worked'), 'color' => '#10b981', 'lines' => (array) $brief->worked],
                ['title' => __('newsroom.brief.attention'), 'color' => '#f59e0b', 'lines' => (array) $brief->attention],
            ], static fn (array $p): bool => $p['lines'] !== []),
        ];
    }
}
