<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;
use Modules\Seo\Services\RobotsService;
use Modules\Sites\Filament\Pages\SettingsPage;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * robots.txt of the selected site: block AI crawlers with one switch, add custom rules,
 * and see the file exactly as crawlers will get it.
 */
class RobotsSettings extends SettingsPage
{
    use TranslatedPage;

    protected static string $lang = 'seo.robots_settings';

    protected static ?string $slug = 'robots-txt';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBugAnt;

    protected static string|UnitEnum|null $navigationGroup = 'SEO tools';

    protected static ?int $navigationSort = 50;

    protected function tabs(): array
    {
        $robots = app(RobotsService::class);

        return [
            Tab::make('robots.txt')->label(__('seo.robots_settings.robots_txt'))->icon(Heroicon::OutlinedDocumentText)->schema([
                Section::make(__('seo.robots_settings.ai_crawlers'))
                    ->description(__('seo.robots_settings.bots_collect_pages_train_ai_models'))
                    ->schema([
                        Toggle::make('robots.block_ai_crawlers')
                            ->label(__('seo.robots_settings.block_ai_crawlers'))
                            ->helperText(__('seo.robots_settings.blocks', ['bots' => implode(', ', $robots->aiCrawlers())]))
                            ->live(),
                    ]),

                Section::make(__('seo.robots_settings.custom_rules'))
                    ->description(__('seo.robots_settings.added_they_after_default_rules_sitemap'))
                    ->schema([
                        Textarea::make('robots.extra_rules')
                            ->label(__('seo.robots_settings.extra_rules'))
                            ->placeholder("User-agent: SomeBot\nDisallow: /")
                            ->rows(6)
                            ->maxLength(5000)
                            ->extraInputAttributes(['style' => 'font-family: ui-monospace, monospace;'])
                            ->live(onBlur: true),
                    ]),

                Section::make(__('seo.robots_settings.preview'))
                    ->description(__('seo.robots_settings.what_crawlers_get_robots_txt_changes'))
                    ->schema([
                        View::make('seo::filament.robots-preview')
                            ->viewData(fn (Get $get): array => [
                                'content' => $robots->build([
                                    'block_ai_crawlers' => (bool) $get('robots.block_ai_crawlers'),
                                    'extra_rules' => $get('robots.extra_rules'),
                                ]),
                                'url' => tenant()?->url('robots.txt'),
                            ]),
                    ]),
            ]),
        ];
    }
}
