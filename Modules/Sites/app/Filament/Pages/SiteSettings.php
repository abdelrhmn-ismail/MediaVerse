<?php

declare(strict_types=1);

namespace Modules\Sites\Filament\Pages;

use Modules\Core\Enums\MediaFolder;
use BackedEnum;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Modules\Core\Filament\MediaUpload;
use Modules\Media\Filament\LibraryPicker;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * General settings of the selected site: branding, contact and social profiles, comments, privacy.
 * SEO settings have their own page (SeoSettings) under "SEO tools".
 */
class SiteSettings extends SettingsPage
{
    use TranslatedPage;

    protected static string $lang = 'sites.site_settings';

    protected static ?string $slug = 'site-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 10;

    protected function tabs(): array
    {
        return [$this->brandingTab(), $this->contactTab(), $this->commentsTab(), $this->privacyTab()];
    }

    protected function commentsTab(): Tab
    {
        return Tab::make('Comments')->icon(Heroicon::OutlinedChatBubbleLeftRight)->schema([
            Section::make('Reader comments')
                ->description('The comment form under posts. Each post also has its own "Comments" switch. Comments are moderated in Community → Comments.')
                ->schema([
                    Toggle::make('comments.enabled')
                        ->label('Allow comments on this site')
                        ->helperText('Off: no comment form and no comments are shown on any post.')
                        ->default(true),

                    Toggle::make('comments.auto_approve')
                        ->label('Publish new comments at once')
                        ->helperText('Off: new comments wait in "Pending" until an editor approves them.')
                        ->default(false),

                    Toggle::make('comments.require_email')
                        ->label('Ask for an email address')
                        ->helperText('The email is never shown on the site.')
                        ->default(true),
                ]),
        ]);
    }

    protected function brandingTab(): Tab
    {
        return Tab::make('Branding')->icon(Heroicon::OutlinedSwatch)->schema([
            Section::make()->columns(2)->schema([
                LibraryPicker::on(MediaUpload::image('branding.logo', MediaFolder::Branding, name: fn () => tenant('name').' logo')
                    ->label('Logo')),

                LibraryPicker::on(MediaUpload::image('branding.logo_dark', MediaFolder::Branding, name: fn () => tenant('name').' logo dark')
                    ->label('Logo for dark backgrounds')),

                // Kept as PNG/ICO: browsers and Google expect a classic favicon format.
                MediaUpload::image('branding.favicon', MediaFolder::Branding, name: 'favicon', optimize: false)
                    ->label('Favicon')
                    ->helperText('Square PNG, at least 48×48 (Google shows it next to your results).')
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
