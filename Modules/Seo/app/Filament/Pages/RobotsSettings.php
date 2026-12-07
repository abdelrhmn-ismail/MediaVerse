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

/**
 * robots.txt of the selected site: block AI crawlers with one switch, add custom rules,
 * and see the file exactly as crawlers will get it.
 */
class RobotsSettings extends SettingsPage
{
    protected static ?string $slug = 'robots-txt';

    protected static ?string $title = 'robots.txt & crawlers';

    protected static ?string $navigationLabel = 'robots.txt & crawlers';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBugAnt;

    protected static string|UnitEnum|null $navigationGroup = 'SEO tools';

    protected static ?int $navigationSort = 50;

    protected function tabs(): array
    {
        $robots = app(RobotsService::class);

        return [
            Tab::make('robots.txt')->icon(Heroicon::OutlinedDocumentText)->schema([
                Section::make('AI crawlers')
                    ->description('Bots that collect pages to train AI models or to answer questions in AI tools. Blocking them does not affect Google or Bing search results.')
                    ->schema([
                        Toggle::make('robots.block_ai_crawlers')
                            ->label('Block AI crawlers')
                            ->helperText('Blocks: '.implode(', ', $robots->aiCrawlers()).'.')
                            ->live(),
                    ]),

                Section::make('Custom rules')
                    ->description('Added as they are, after the default rules. The sitemap lines are always added at the end.')
                    ->schema([
                        Textarea::make('robots.extra_rules')
                            ->label('Extra rules')
                            ->placeholder("User-agent: SomeBot\nDisallow: /")
                            ->rows(6)
                            ->maxLength(5000)
                            ->extraInputAttributes(['style' => 'font-family: ui-monospace, monospace;'])
                            ->live(onBlur: true),
                    ]),

                Section::make('Preview')
                    ->description('What crawlers get at /robots.txt, with your changes (save to publish them). A site that is not live, or not indexed (SEO settings), blocks every crawler.')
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
