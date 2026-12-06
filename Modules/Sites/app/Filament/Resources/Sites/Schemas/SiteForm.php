<?php

declare(strict_types=1);

namespace Modules\Sites\Filament\Resources\Sites\Schemas;

use Closure;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Modules\Core\Enums\SiteNiche;
use Modules\Core\Enums\SiteStatus;
use Modules\Core\Support\Themes;
use Modules\Sites\Services\SiteService;

class SiteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make()
                    ->persistTabInQueryString()
                    ->tabs([
                        self::generalTab(),
                        self::brandingTab(),
                        self::seoTab(),
                    ]),
            ]);
    }

    protected static function generalTab(): Tab
    {
        return Tab::make('General')->schema([
            Section::make('Site')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(100),

                    TextInput::make('id')
                        ->label('Site ID')
                        ->helperText('Lowercase letters, numbers and underscores. Used in the database name; cannot be changed later.')
                        ->required()
                        ->maxLength(30)
                        ->regex('/^[a-z][a-z0-9_]*$/')
                        ->unique(ignoreRecord: true)
                        ->disabledOn('edit')
                        ->dehydrated(fn (string $operation) => $operation === 'create'),

                    Select::make('niche')
                        ->options(SiteNiche::class)
                        ->required(),

                    Select::make('theme')
                        ->options(fn () => Themes::options())
                        ->required()
                        ->in(fn () => array_keys(Themes::options())),

                    Select::make('status')
                        ->options(SiteStatus::class)
                        ->default(SiteStatus::Draft)
                        ->required()
                        ->helperText('Draft sites are hidden from the public. Maintenance shows a maintenance page.'),
                ]),

            Section::make('Domains')
                ->description('Every domain listed here opens this site. The first one is used for links.')
                ->schema([
                    // Saved by SiteService (not a Filament relationship), see CreateSite / EditSite.
                    Repeater::make('domains')
                        ->hiddenLabel()
                        ->simple(
                            TextInput::make('domain')
                                ->required()
                                ->maxLength(255)
                                ->regex('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/')
                                ->notIn(fn () => config('tenancy.central_domains'))
                                ->distinct()
                                ->rule(fn ($livewire) => function (string $attribute, mixed $value, Closure $fail) use ($livewire): void {
                                    if (app(SiteService::class)->domainIsTaken((string) $value, data_get($livewire, 'record.id'))) {
                                        $fail('This domain is already used by another site.');
                                    }
                                })
                                ->placeholder('finance.mediaverse.localhost'),
                        )
                        ->minItems(1)
                        ->defaultItems(1)
                        ->reorderable(false)
                        ->addActionLabel('Add domain'),
                ]),
        ]);
    }

    protected static function brandingTab(): Tab
    {
        return Tab::make('Branding')->schema([
            Section::make('Look')
                ->columns(2)
                ->schema([
                    FileUpload::make('settings.logo')
                        ->label('Logo')
                        ->image()
                        ->disk('public')
                        ->directory('sites/logos')
                        ->maxSize(2048),

                    FileUpload::make('settings.favicon')
                        ->label('Favicon')
                        ->image()
                        ->disk('public')
                        ->directory('sites/favicons')
                        ->maxSize(512),

                    ColorPicker::make('settings.primary_color')
                        ->label('Primary color'),

                    TextInput::make('settings.tagline')
                        ->label('Tagline')
                        ->maxLength(150),
                ]),

            Section::make('Contact & social')
                ->columns(2)
                ->schema([
                    TextInput::make('settings.contact_email')
                        ->label('Contact email')
                        ->email(),

                    Grid::make(2)
                        ->columnSpanFull()
                        ->schema(collect(['x' => 'X (Twitter)', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'tiktok' => 'TikTok'])
                            ->map(fn (string $label, string $key) => TextInput::make("settings.social.{$key}")
                                ->label($label)
                                ->url()
                                ->maxLength(255))
                            ->values()
                            ->all()),
                ]),
        ]);
    }

    protected static function seoTab(): Tab
    {
        return Tab::make('SEO')->schema([
            Section::make('Defaults')
                ->description('Used on pages that have no SEO fields of their own, such as the home page.')
                ->schema([
                    TextInput::make('settings.seo.title')
                        ->label('Meta title')
                        ->maxLength(70),

                    Textarea::make('settings.seo.description')
                        ->label('Meta description')
                        ->rows(3)
                        ->maxLength(170),

                    FileUpload::make('settings.seo.og_image')
                        ->label('Default share image')
                        ->image()
                        ->disk('public')
                        ->directory('sites/og'),
                ]),
        ]);
    }
}
