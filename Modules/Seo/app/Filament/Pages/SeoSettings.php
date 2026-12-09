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
        return Tab::make('SEO defaults')->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
            Section::make('Titles')
                ->description('Placeholders: %title% (page title), %site% (site name), %separator%, %category%.')
                ->columns(2)
                ->schema([
                    TextInput::make('seo.title_template')
                        ->label('Title template')
                        ->placeholder('%title% %separator% %site%')
                        ->required(),

                    Select::make('seo.separator')
                        ->label('Separator')
                        ->options(['|' => '|', '-' => '-', '–' => '–', '—' => '—', '·' => '·', '•' => '•', '»' => '»'])
                        ->required(),
                ]),

            Section::make('Home page')->schema([
                TextInput::make('seo.home_title')
                    ->label('Meta title')
                    ->maxLength(70)
                    ->helperText('Up to about 60 characters are shown in Google.'),

                Textarea::make('seo.home_description')
                    ->label('Meta description')
                    ->rows(3)
                    ->maxLength(170)
                    ->helperText('120–160 characters work best.'),

                TagsInput::make('seo.home_keywords')->label('Keywords'),
            ]),

            Section::make('Defaults for every page')->columns(2)->schema([
                LibraryPicker::on(MediaUpload::image('seo.default_og_image', MediaFolder::Seo, name: fn () => tenant('name').' share image')
                    ->label('Default share image (1200×630)')
                    ->helperText('Used on social networks when a page has no image of its own.')
                    ->columnSpanFull()),

                TextInput::make('seo.twitter_site')->label('X (Twitter) @handle')->prefix('@'),

                Select::make('seo.max_image_preview')
                    ->label('Max image preview')
                    ->helperText('"Large" lets Google show big images in Discover and Top stories.')
                    ->options(['none' => 'None', 'standard' => 'Standard', 'large' => 'Large']),

                Toggle::make('seo.index')->label('Let search engines index the site')->default(true),

                Toggle::make('seo.follow')->label('Let search engines follow links')->default(true),
            ]),

            Section::make('Google News')->columns(2)->schema([
                TextInput::make('seo.news_publication_name')
                    ->label('Publication name')
                    ->helperText('Shown in the news sitemap. Usually the site name.'),

                Toggle::make('seo.news_sitemap')->label('Publish a Google News sitemap')->default(true),
            ]),
        ]);
    }

    protected function schemaTab(): Tab
    {
        return Tab::make('Structured data')->icon(Heroicon::OutlinedCodeBracket)->schema([
            Section::make('Organization')
                ->description('Printed as JSON-LD on every page so search engines know who publishes the site.')
                ->columns(2)
                ->schema([
                    Select::make('schema.organization_type')
                        ->label('Type')
                        ->options([
                            'NewsMediaOrganization' => 'News media organization',
                            'Organization' => 'Organization',
                            'Corporation' => 'Corporation',
                        ]),

                    TextInput::make('schema.organization_name')->label('Legal name'),

                    TextInput::make('schema.founding_date')->label('Founding date')->placeholder('2026'),

                    TextInput::make('schema.publishing_principles')->label('Publishing principles URL')->url(),

                    TextInput::make('schema.ethics_policy')->label('Ethics policy URL')->url(),

                    TextInput::make('schema.corrections_policy')->label('Corrections policy URL')->url(),
                ]),
        ]);
    }

    protected function verificationTab(): Tab
    {
        return Tab::make('Verification')->icon(Heroicon::OutlinedShieldCheck)->schema([
            Section::make('Search engine and tool verification')
                ->description('Paste only the code from the meta tag content="...".')
                ->columns(2)
                ->schema([
                    TextInput::make('verification.google')->label('Google Search Console'),
                    TextInput::make('verification.bing')->label('Bing Webmaster Tools'),
                    TextInput::make('verification.yandex')->label('Yandex'),
                    TextInput::make('verification.pinterest')->label('Pinterest'),
                    TextInput::make('verification.facebook_domain')->label('Facebook domain verification'),
                ]),
        ]);
    }
}
