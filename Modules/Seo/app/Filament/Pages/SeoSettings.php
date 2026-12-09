<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Pages;

use Modules\Core\Enums\MediaFolder;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Modules\Core\Filament\MediaUpload;
use Modules\Media\Filament\LibraryPicker;
use Modules\Sites\Filament\Pages\SettingsPage;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * SEO settings of the selected site: title templates, home page meta, defaults for every page,
 * Google News, structured data (Organization) and search engine verification codes.
 */
class SeoSettings extends SettingsPage
{
    use TranslatedPage;

    protected static string $lang = 'seo.seo_settings';

    protected static ?string $slug = 'seo-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'SEO tools';

    protected static ?int $navigationSort = 20;

    protected function tabs(): array
    {
        return [$this->defaultsTab(), $this->schemaTab(), $this->verificationTab()];
    }

    protected function defaultsTab(): Tab
    {
        return Tab::make('SEO defaults')->label(__('seo.seo_settings.seo_defaults'))->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
            Section::make(__('seo.seo_settings.titles'))
                ->description(__('seo.seo_settings.placeholders_title_page_title_site_site'))
                ->columns(2)
                ->schema([
                    TextInput::make('seo.title_template')
                        ->label(__('seo.seo_settings.title_template'))
                        ->placeholder(__('seo.seo_settings.title_separator_site'))
                        ->required(),

                    Select::make('seo.separator')
                        ->label(__('seo.seo_settings.separator'))
                        ->options(['|' => '|', '-' => '-', '–' => '–', '—' => '—', '·' => '·', '•' => '•', '»' => '»'])
                        ->required(),
                ]),

            Section::make(__('seo.seo_settings.home_page'))->schema([
                TextInput::make('seo.home_title')
                    ->label(__('seo.seo_settings.meta_title'))
                    ->maxLength(70)
                    ->helperText(__('seo.seo_settings.up_about_60_characters_shown_google')),

                Textarea::make('seo.home_description')
                    ->label(__('seo.seo_settings.meta_description'))
                    ->rows(3)
                    ->maxLength(170)
                    ->helperText(__('seo.seo_settings.t_120_160_characters_work_best')),

                TagsInput::make('seo.home_keywords')->label(__('seo.seo_settings.keywords')),
            ]),

            Section::make(__('seo.seo_settings.defaults_every_page'))->columns(2)->schema([
                LibraryPicker::on(MediaUpload::image('seo.default_og_image', MediaFolder::Seo, name: fn () => tenant('name').' '.__('seo.seo_settings.share_image_name'))
                    ->label(__('seo.seo_settings.default_share_image_1200_630'))
                    ->helperText(__('seo.seo_settings.used_social_networks_when_page_has'))
                    ->columnSpanFull()),

                TextInput::make('seo.twitter_site')->label(__('seo.seo_settings.x_twitter_handle'))->prefix('@'),

                Select::make('seo.max_image_preview')
                    ->label(__('seo.seo_settings.max_image_preview'))
                    ->helperText(__('seo.seo_settings.large_lets_google_show_big_images'))
                    ->options(['none' => __('seo.options.none'), 'standard' => __('seo.options.standard'), 'large' => __('seo.options.large')]),

                Toggle::make('seo.index')->label(__('seo.seo_settings.let_search_engines_index_site'))->default(true),

                Toggle::make('seo.follow')->label(__('seo.seo_settings.let_search_engines_follow_links'))->default(true),
            ]),

            Section::make(__('seo.seo_settings.google_news'))->columns(2)->schema([
                TextInput::make('seo.news_publication_name')
                    ->label(__('seo.seo_settings.publication_name'))
                    ->helperText(__('seo.seo_settings.shown_news_sitemap_usually_site_name')),

                Toggle::make('seo.news_sitemap')->label(__('seo.seo_settings.publish_google_news_sitemap'))->default(true),
            ]),
        ]);
    }

    protected function schemaTab(): Tab
    {
        return Tab::make('Structured data')->label(__('seo.seo_settings.structured_data'))->icon(Heroicon::OutlinedCodeBracket)->schema([
            Section::make(__('seo.seo_settings.organization'))
                ->description(__('seo.seo_settings.printed_json_ld_every_page_so'))
                ->columns(2)
                ->schema([
                    Select::make('schema.organization_type')
                        ->label(__('seo.seo_settings.type'))
                        ->options([
                            'NewsMediaOrganization' => __('seo.options.org.news'),
                            'Organization' => __('seo.options.org.org'),
                            'Corporation' => __('seo.options.org.corp'),
                        ]),

                    TextInput::make('schema.organization_name')->label(__('seo.seo_settings.legal_name')),

                    TextInput::make('schema.founding_date')->label(__('seo.seo_settings.founding_date'))->placeholder('2026'),

                    TextInput::make('schema.publishing_principles')->label(__('seo.seo_settings.publishing_principles_url'))->url(),

                    TextInput::make('schema.ethics_policy')->label(__('seo.seo_settings.ethics_policy_url'))->url(),

                    TextInput::make('schema.corrections_policy')->label(__('seo.seo_settings.corrections_policy_url'))->url(),
                ]),
        ]);
    }

    protected function verificationTab(): Tab
    {
        return Tab::make('Verification')->label(__('seo.seo_settings.verification'))->icon(Heroicon::OutlinedShieldCheck)->schema([
            Section::make(__('seo.seo_settings.search_engine_tool_verification'))
                ->description(__('seo.seo_settings.paste_only_code_meta_tag_content'))
                ->columns(2)
                ->schema([
                    TextInput::make('verification.google')->label(__('seo.seo_settings.google_search_console')),
                    TextInput::make('verification.bing')->label(__('seo.seo_settings.bing_webmaster_tools')),
                    TextInput::make('verification.yandex')->label(__('seo.seo_settings.yandex')),
                    TextInput::make('verification.pinterest')->label(__('seo.seo_settings.pinterest')),
                    TextInput::make('verification.facebook_domain')->label(__('seo.seo_settings.facebook_domain_verification')),
                ]),
        ]);
    }
}
