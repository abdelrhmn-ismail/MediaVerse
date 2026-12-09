<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Pages;

use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;
use Modules\Articles\Filament\Resources\Articles\ArticleResource;
use Modules\Articles\Models\Article;
use Modules\Articles\Services\ContentOpsService;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * Month view of scheduled and published articles of the selected site.
 */
class EditorialCalendar extends Page
{
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'articles.editorial_calendar';

    protected static ?string $slug = 'editorial-calendar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 50;

    protected string $view = 'articles::filament.pages.editorial-calendar';

    /** Shown month, "Y-m". */
    #[Url]
    public string $month = '';

    public function mount(): void
    {
        $this->month = $this->validMonth($this->month)->format('Y-m');
    }

    public function getHeading(): string|Htmlable
    {
        return $this->validMonth($this->month)->translatedFormat('F Y');
    }

    public function previousMonth(): void
    {
        $this->month = $this->validMonth($this->month)->subMonth()->format('Y-m');
    }

    public function nextMonth(): void
    {
        $this->month = $this->validMonth($this->month)->addMonth()->format('Y-m');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('previous')->label(__('articles.editorial_calendar.previous'))->icon(Heroicon::OutlinedChevronLeft)->color('gray')->action(fn () => $this->previousMonth()),
            Action::make('today')->label(__('articles.editorial_calendar.month'))->color('gray')->action(fn () => $this->month = now()->format('Y-m')),
            Action::make('next')->label(__('articles.editorial_calendar.next'))->icon(Heroicon::OutlinedChevronRight)->iconPosition('after')->color('gray')->action(fn () => $this->nextMonth()),
            Action::make('new')->label(__('articles.editorial_calendar.add_post'))->icon(Heroicon::OutlinedPlus)->url(ArticleResource::getUrl('create')),
        ];
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $calendar = app(ContentOpsService::class)->calendar($this->validMonth($this->month));
        $item = fn (Article $article) => [
            'title' => $article->title,
            'time' => $article->published_at->format('H:i'),
            'url' => ArticleResource::getUrl('edit', ['record' => $article->id]),
        ];

        return [
            'weekdays' => array_map(fn (int $i): string => CarbonImmutable::now()->startOfWeek(CarbonImmutable::MONDAY)->addDays($i)->translatedFormat('D'), range(0, 6)),
            'weeks' => array_map(fn (array $week) => array_map(fn (array $day) => [
                'day' => $day['date']->day,
                'inMonth' => $day['inMonth'],
                'isToday' => $day['isToday'],
                'scheduled' => $day['scheduled']->map($item)->all(),
                'published' => $day['published']->map($item)->all(),
                'countLabel' => match ($count = $day['scheduled']->count() + $day['published']->count()) {
                    0 => null,
                    1 => '1 article',
                    default => "{$count} articles",
                },
            ], $week), $calendar['weeks']),
        ];
    }

    protected function validMonth(string $month): CarbonImmutable
    {
        return preg_match('/^\d{4}-\d{2}$/', $month)
            ? CarbonImmutable::createFromFormat('!Y-m', $month)
            : CarbonImmutable::today()->startOfMonth();
    }
}
