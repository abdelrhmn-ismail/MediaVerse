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
                ->label(__('seo.indexing_settings.submit_sitemap_urls_now'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription(__('seo.indexing_settings.sends_home_page_every_category_newest'))
                ->action(function (IndexNowService $indexNow): void {
                    $count = $indexNow->submitSitemapUrls();

                    $count > 0
                        ? Notification::make()->success()->title(trans_choice('seo.indexing_settings.urls_sent', $count, ['count' => $count]))->send()
                        : Notification::make()->warning()->title(__('seo.indexing_settings.nothing_sent'))->body(__('seo.indexing_settings.turn_indexnow_save_first_never_runs'))->send();
                }),
        ];
    }

    protected function tabs(): array
    {
        return [$this->rulesTab(), $this->indexNowTab(), $this->searchConsoleTab()];
    }

    protected function rulesTab(): Tab
    {
        return Tab::make('Index rules')->label(__('seo.indexing_settings.index_rules'))->icon(Heroicon::OutlinedFunnel)->schema([
            Section::make(__('seo.indexing_settings.keep_thin_pages_out_search_results'))
                ->description(__('seo.indexing_settings.these_pages_get_noindex_follow_google'))
                ->schema([
                    TextInput::make('indexing.noindex_tags_below')
                        ->label(__('seo.indexing_settings.noindex_tag_pages_fewer_articles_than'))
                        ->helperText(__('seo.indexing_settings.tag_page_only_one_two_articles'))
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(100)
                        ->required()
                        ->suffix('articles'),

                    Toggle::make('indexing.noindex_authors')
                        ->label(__('seo.indexing_settings.noindex_author_pages'))
                        ->helperText(__('seo.indexing_settings.sites_one_two_authors_whose_pages')),

                    Toggle::make('indexing.noindex_paginated')
                        ->label(__('seo.indexing_settings.noindex_page_2_3_categories_tags'))
                        ->helperText(__('seo.indexing_settings.usually_best_left_off_google_uses')),
                ]),
        ]);
    }

    protected function indexNowTab(): Tab
    {
        return Tab::make('IndexNow')->label(__('seo.indexing_settings.indexnow'))->icon(Heroicon::OutlinedBolt)->schema([
            Section::make(__('seo.indexing_settings.indexnow'))
                ->description(__('seo.indexing_settings.tells_bing_yandex_seznam_naver_yep'))
                ->schema([
                    Toggle::make('indexing.indexnow_enabled')
                        ->label(__('seo.indexing_settings.ping_indexnow_when_article_published_changed')),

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

    protected function searchConsoleTab(): Tab
    {
        return Tab::make('Search Console')->label(__('seo.indexing_settings.search_console'))->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
            TextInput::make('indexing.search_console_property')
                ->label(__('seo.indexing_settings.search_console_property'))
                ->helperText(__('seo.indexing_settings.search_console_property_help'))
                ->placeholder('sc-domain:example.com')
                ->maxLength(255),
        ]);
    }
}
