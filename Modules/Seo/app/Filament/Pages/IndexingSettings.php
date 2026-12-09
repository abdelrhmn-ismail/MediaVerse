<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;
use Modules\Core\Support\ContentCache;
use Modules\Seo\Services\IndexNowService;
use Modules\Sites\Filament\Pages\SettingsPage;
use Modules\Sites\Services\SiteSettingsService;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * Indexing of the selected site: which listing pages search engines may index (index rules),
 * and IndexNow pings to Bing, Yandex and the other IndexNow engines.
 */
class IndexingSettings extends SettingsPage
{
    use TranslatedPage;

    protected static string $lang = 'seo.indexing_settings';

    protected static ?string $slug = 'indexing';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static string|UnitEnum|null $navigationGroup = 'SEO tools';

    protected static ?int $navigationSort = 60;

    public function mount(SiteSettingsService $settings): void
    {
        // The key file must exist before IndexNow is switched on.
        app(IndexNowService::class)->key();

        parent::mount($settings);
    }

    public function save(SiteSettingsService $settings): void
    {
        parent::save($settings);

        // Author pages may leave the sitemap.
        ContentCache::flush();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('submitSitemap')
                ->label('Submit sitemap URLs now')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Sends the home page, every category and the newest articles to IndexNow. Use it once after turning IndexNow on, or after big changes.')
                ->action(function (IndexNowService $indexNow): void {
                    $count = $indexNow->submitSitemapUrls();

                    $count > 0
                        ? Notification::make()->success()->title("{$count} URLs sent to IndexNow")->send()
                        : Notification::make()->warning()->title('Nothing sent')->body('Turn IndexNow on and save first. It never runs when the site is not live or search engines may not index it (SEO settings).')->send();
                }),
        ];
    }

    protected function tabs(): array
    {
        return [$this->rulesTab(), $this->indexNowTab()];
    }

    protected function rulesTab(): Tab
    {
        return Tab::make('Index rules')->icon(Heroicon::OutlinedFunnel)->schema([
            Section::make('Keep thin pages out of search results')
                ->description('These pages get "noindex, follow": Google leaves them out of results but still follows their links to your articles. Search results pages are always "noindex".')
                ->schema([
                    TextInput::make('indexing.noindex_tags_below')
                        ->label('Noindex tag pages with fewer articles than')
                        ->helperText('A tag page with only one or two articles is thin content. 0 indexes every tag page.')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(100)
                        ->required()
                        ->suffix('articles'),

                    Toggle::make('indexing.noindex_authors')
                        ->label('Noindex author pages')
                        ->helperText('For sites with one or two authors, whose pages repeat the home page. They also leave the sitemap.'),

                    Toggle::make('indexing.noindex_paginated')
                        ->label('Noindex page 2, 3, … of categories, tags and authors')
                        ->helperText('Usually best left off: Google uses these pages to find older articles.'),
                ]),
        ]);
    }

    protected function indexNowTab(): Tab
    {
        return Tab::make('IndexNow')->icon(Heroicon::OutlinedBolt)->schema([
            Section::make('IndexNow')
                ->description('Tells Bing, Yandex, Seznam, Naver and Yep about new, changed and removed articles within minutes. Google does not use IndexNow (it reads the sitemaps).')
                ->schema([
                    Toggle::make('indexing.indexnow_enabled')
                        ->label('Ping IndexNow when an article is published, changed or removed'),

                    View::make('seo::filament.indexnow-status')
                        ->viewData(function (): array {
                            $indexNow = app(IndexNowService::class);

                            return [
                                'key' => $indexNow->key(),
                                'keyUrl' => $indexNow->keyUrl(),
                                'enabled' => $indexNow->isEnabled(),
                                'submissions' => $indexNow->recentSubmissions(10),
                            ];
                        }),
                ]),
        ]);
    }
}
