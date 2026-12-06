<?php

declare(strict_types=1);

namespace Modules\Sites\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Support\SiteMedia;
use Modules\Sites\Services\SiteSettingsService;
use UnitEnum;

/**
 * Settings of the selected site, stored in that site's own database.
 */
class SiteSettings extends Page
{
    use RequiresSelectedSite;

    protected static ?string $slug = 'site-settings';

    protected static ?string $title = 'Site settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Site';

    protected static ?int $navigationSort = 90;

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(SiteSettingsService $settings): void
    {
        $this->form->fill($settings->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make()
                    ->persistTabInQueryString()
                    ->tabs([
                        $this->brandingTab(),
                        $this->contactTab(),
                        $this->seoTab(),
                        $this->schemaTab(),
                        $this->verificationTab(),
                        $this->privacyTab(),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Save settings')
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                    ])->sticky(),
                ]),
        ]);
    }

    public function save(SiteSettingsService $settings): void
    {
        $settings->save($this->form->getState());

        Notification::make()->success()->title('Settings saved')->send();
    }

    protected function brandingTab(): Tab
    {
        return Tab::make('Branding')->icon(Heroicon::OutlinedSwatch)->schema([
            Section::make()->columns(2)->schema([
                FileUpload::make('branding.logo')
                    ->label('Logo')
                    ->image()
                    ->disk(SiteMedia::DISK)
                    ->directory(fn () => SiteMedia::directory('branding'))
                    ->maxSize(2048),

                FileUpload::make('branding.logo_dark')
                    ->label('Logo for dark backgrounds')
                    ->image()
                    ->disk(SiteMedia::DISK)
                    ->directory(fn () => SiteMedia::directory('branding'))
                    ->maxSize(2048),

                FileUpload::make('branding.favicon')
                    ->label('Favicon')
                    ->image()
                    ->disk(SiteMedia::DISK)
                    ->directory(fn () => SiteMedia::directory('branding'))
                    ->maxSize(512),

                TextInput::make('branding.tagline')
                    ->label('Tagline')
                    ->maxLength(150),

                ColorPicker::make('branding.primary_color')->label('Primary color'),

                ColorPicker::make('branding.accent_color')->label('Accent color'),
            ]),
        ]);
    }

    protected function contactTab(): Tab
    {
        $socials = [
            'x' => 'X (Twitter)', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube',
            'linkedin' => 'LinkedIn', 'tiktok' => 'TikTok', 'telegram' => 'Telegram', 'whatsapp' => 'WhatsApp channel',
        ];

        return Tab::make('Contact & social')->icon(Heroicon::OutlinedAtSymbol)->schema([
            Section::make('Contact')->columns(2)->schema([
                TextInput::make('contact.email')->label('Contact email')->email(),
                TextInput::make('contact.advertising_email')->label('Advertising email')->email(),
                TextInput::make('contact.phone')->label('Phone')->tel(),
                Textarea::make('contact.address')->label('Address')->rows(2),
            ]),

            Section::make('Social profiles')
                ->description('Also used as "sameAs" links in the Organization schema.')
                ->schema([
                    Grid::make(2)->schema(collect($socials)
                        ->map(fn (string $label, string $key) => TextInput::make("social.{$key}")->label($label)->url()->maxLength(255))
                        ->values()
                        ->all()),
                ]),
        ]);
    }

    protected function seoTab(): Tab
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
                TextInput::make('seo.home_title')->label('Meta title')->maxLength(70),
                Textarea::make('seo.home_description')->label('Meta description')->rows(3)->maxLength(170),
                TagsInput::make('seo.home_keywords')->label('Keywords'),
            ]),

            Section::make('Defaults for every page')->columns(2)->schema([
                FileUpload::make('seo.default_og_image')
                    ->label('Default share image (1200×630)')
                    ->image()
                    ->disk(SiteMedia::DISK)
                    ->directory(fn () => SiteMedia::directory('seo'))
                    ->columnSpanFull(),

                TextInput::make('seo.twitter_site')->label('X (Twitter) @handle')->prefix('@'),

                Select::make('seo.max_image_preview')
                    ->label('Max image preview')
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

    protected function privacyTab(): Tab
    {
        return Tab::make('Privacy & analytics')->icon(Heroicon::OutlinedEye)->schema([
            Section::make('Visitor analytics')
                ->description('Visits are recorded in this site\'s own database. IP addresses are never stored: they are used only to look up the country and city.')
                ->schema([
                    Toggle::make('privacy.analytics_enabled')
                        ->label('Record visitor analytics')
                        ->default(true),

                    Toggle::make('privacy.respect_dnt')
                        ->label('Do not record visitors who send "Do Not Track" or "Global Privacy Control"')
                        ->default(true),
                ]),
        ]);
    }
}
