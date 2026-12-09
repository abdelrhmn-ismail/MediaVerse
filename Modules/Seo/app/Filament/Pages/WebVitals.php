<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;
use Modules\Seo\Services\WebVitalsService;
use Throwable;
use UnitEnum;

/**
 * Core Web Vitals of the selected site: real visitors' LCP, INP and CLS (Chrome UX Report) for the
 * site and its main pages, and PageSpeed tests on demand. Data: Modules\Seo\Services\WebVitalsService.
 */
class WebVitals extends Page
{
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'seo.web_vitals';

    protected static ?string $slug = 'core-web-vitals';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static string|UnitEnum|null $navigationGroup = 'SEO tools';

    protected static ?int $navigationSort = 7;

    protected string $view = 'seo::filament.web-vitals';

    protected static function editorsOnly(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['report' => app(WebVitalsService::class)->report()];
    }

    protected function getHeaderActions(): array
    {
        $ready = fn (WebVitalsService $vitals): bool => $vitals->hasKey() && $vitals->origin() !== null;

        return [
            Action::make('pagespeed')
                ->label(__('seo.web_vitals.test'))
                ->icon(Heroicon::OutlinedPlay)
                ->visible($ready)
                ->schema(fn (WebVitalsService $vitals): array => [
                    Select::make('url')
                        ->label(__('seo.web_vitals.page'))
                        ->options($vitals->pages())
                        ->default(array_key_first($vitals->pages())),
                    TextInput::make('other')
                        ->label(__('seo.web_vitals.other_page'))
                        ->placeholder('/markets')
                        ->helperText(__('seo.web_vitals.other_page_help'))
                        ->maxLength(500),
                ])
                ->modalSubmitActionLabel(__('seo.web_vitals.run'))
                ->action(function (array $data, WebVitalsService $vitals): void {
                    set_time_limit(180);

                    try {
                        $result = $vitals->test(trim((string) ($data['other'] ?? '')) ?: (string) ($data['url'] ?? ''));
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title(__('seo.web_vitals.test_failed'))->body($e->getMessage())->persistent()->send();

                        return;
                    }

                    Notification::make()->success()->title(__('seo.web_vitals.tested', ['score' => $result['score'] ?? '—']))->body($result['url'])->send();
                }),

            Action::make('refresh')
                ->label(__('seo.web_vitals.refresh'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->visible($ready)
                ->action(function (WebVitalsService $vitals): void {
                    $report = $vitals->report(fresh: true);

                    $report['error'] !== null
                        ? Notification::make()->danger()->title(__('seo.web_vitals.refresh_failed'))->body($report['error'])->send()
                        : Notification::make()->success()->title(__('seo.web_vitals.refreshed'))->send();
                }),
        ];
    }
}
