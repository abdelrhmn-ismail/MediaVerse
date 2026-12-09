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
 * General settings of the selected site: branding, contact and social profiles, comments, privacy, speed.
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
        return [$this->brandingTab(), $this->contactTab(), $this->commentsTab(), $this->privacyTab(), $this->speedTab()];
    }

    protected function commentsTab(): Tab
    {
        return Tab::make('Comments')->label(__('sites.site_settings.comments'))->icon(Heroicon::OutlinedChatBubbleLeftRight)->schema([
            Section::make(__('sites.site_settings.reader_comments'))
                ->description(__('sites.site_settings.comment_form_under_posts_each_post'))
                ->schema([
                    Toggle::make('comments.enabled')
                        ->label(__('sites.site_settings.allow_comments_site'))
                        ->helperText(__('sites.site_settings.off_no_comment_form_no_comments'))
                        ->default(true),

                    Toggle::make('comments.auto_approve')
                        ->label(__('sites.site_settings.publish_new_comments_once'))
                        ->helperText(__('sites.site_settings.off_new_comments_wait_pending_until'))
                        ->default(false),

                    Toggle::make('comments.require_email')
                        ->label(__('sites.site_settings.ask_email_address'))
                        ->helperText(__('sites.site_settings.email_never_shown_site'))
                        ->default(true),
                ]),
        ]);
    }

    protected function brandingTab(): Tab
    {
        return Tab::make('Branding')->label(__('sites.site_settings.branding'))->icon(Heroicon::OutlinedSwatch)->schema([
            Section::make()->columns(2)->schema([
                LibraryPicker::on(MediaUpload::image('branding.logo', MediaFolder::Branding, name: fn () => tenant('name').' logo')
                    ->label(__('sites.site_settings.logo'))),

                LibraryPicker::on(MediaUpload::image('branding.logo_dark', MediaFolder::Branding, name: fn () => tenant('name').' logo dark')
                    ->label(__('sites.site_settings.logo_dark_backgrounds'))),

                // Kept as PNG/ICO: browsers and Google expect a classic favicon format.
                MediaUpload::image('branding.favicon', MediaFolder::Branding, name: 'favicon', optimize: false)
                    ->label(__('sites.site_settings.favicon'))
                    ->helperText(__('sites.site_settings.square_png_least_48_48_google'))
                    ->maxSize(512),

                TextInput::make('branding.tagline')
                    ->label(__('sites.site_settings.tagline'))
                    ->maxLength(150),

                ColorPicker::make('branding.primary_color')->label(__('sites.site_settings.primary_color')),

                ColorPicker::make('branding.accent_color')->label(__('sites.site_settings.accent_color')),
            ]),
        ]);
    }

    protected function contactTab(): Tab
    {
        $socials = [
            'x' => 'X (Twitter)', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube',
            'linkedin' => 'LinkedIn', 'tiktok' => 'TikTok', 'telegram' => 'Telegram', 'whatsapp' => __('sites.site_settings.whatsapp_channel'),
        ];

        return Tab::make('Contact & social')->label(__('sites.site_settings.contact_social'))->icon(Heroicon::OutlinedAtSymbol)->schema([
            Section::make(__('sites.site_settings.contact'))->columns(2)->schema([
                TextInput::make('contact.email')->label(__('sites.site_settings.contact_email'))->email(),
                TextInput::make('contact.advertising_email')->label(__('sites.site_settings.advertising_email'))->email(),
                TextInput::make('contact.phone')->label(__('sites.site_settings.phone'))->tel(),
                Textarea::make('contact.address')->label(__('sites.site_settings.address'))->rows(2),
            ]),

            Section::make(__('sites.site_settings.social_profiles'))
                ->description(__('sites.site_settings.also_used_sameas_links_organization_schema'))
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
        return Tab::make('Privacy & analytics')->label(__('sites.site_settings.privacy_analytics'))->icon(Heroicon::OutlinedEye)->schema([
            Section::make(__('sites.site_settings.visitor_analytics'))
                ->description(__('sites.site_settings.visits_recorded_site_s_own_database'))
                ->schema([
                    Toggle::make('privacy.analytics_enabled')
                        ->label(__('sites.site_settings.record_visitor_analytics'))
                        ->default(true),

                    Toggle::make('privacy.respect_dnt')
                        ->label(__('sites.site_settings.do_not_record_visitors_who_send'))
                        ->default(true),
                ]),
        ]);
    }

    protected function speedTab(): Tab
    {
        return Tab::make('Speed')->label(__('sites.site_settings.speed'))->icon(Heroicon::OutlinedBolt)->schema([
            Section::make(__('sites.site_settings.page_cache'))
                ->description(__('sites.site_settings.page_cache_help'))
                ->schema([
                    Toggle::make('performance.page_cache')
                        ->label(__('sites.site_settings.page_cache_on'))
                        ->default(true),

                    TextInput::make('performance.page_cache_minutes')
                        ->label(__('sites.site_settings.page_cache_minutes'))
                        ->helperText(__('sites.site_settings.page_cache_minutes_help'))
                        ->numeric()->integer()->minValue(1)->maxValue(60)->default(5)
                        ->suffix(__('sites.site_settings.minutes')),
                ]),
        ]);
    }
}
