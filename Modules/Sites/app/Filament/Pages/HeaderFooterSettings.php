<?php

declare(strict_types=1);

namespace Modules\Sites\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * Header & footer of the selected site: footer texts and custom code added to every page
 * (analytics, ad networks, verification tags). Footer links come from the site's menus.
 */
class HeaderFooterSettings extends SettingsPage
{
    use TranslatedPage;

    protected static string $lang = 'sites.header_footer_settings';

    protected static ?string $slug = 'header-footer';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 20;

    protected function tabs(): array
    {
        return [$this->footerTab(), $this->codeTab()];
    }

    protected function footerTab(): Tab
    {
        return Tab::make('Footer')->label(__('sites.header_footer_settings.footer'))->icon(Heroicon::OutlinedBars3BottomLeft)->schema([
            Section::make()->schema([
                Textarea::make('layout.footer_about')
                    ->label(__('sites.header_footer_settings.about_text'))
                    ->helperText(__('sites.header_footer_settings.short_line_about_site_shown_under'))
                    ->rows(3)
                    ->maxLength(500),

                TextInput::make('layout.copyright')
                    ->label(__('sites.header_footer_settings.copyright_line'))
                    ->helperText(__('sites.header_footer_settings.year_becomes_current_year_site_site'))
                    ->placeholder(__('sites.header_footer_settings.year_site_all_rights_reserved'))
                    ->maxLength(255),
            ]),
        ]);
    }

    protected function codeTab(): Tab
    {
        $code = fn (string $key, string $label, string $help) => Textarea::make("code.{$key}")
            ->label($label)
            ->helperText($help)
            ->rows(6)
            ->extraInputAttributes(['class' => 'font-mono text-sm', 'spellcheck' => 'false']);

        return Tab::make('Custom code')->label(__('sites.header_footer_settings.custom_code'))->icon(Heroicon::OutlinedCodeBracket)->schema([
            Section::make()
                ->description(__('sites.header_footer_settings.added_every_page_site_exactly_written'))
                ->schema([
                    $code('head', __('sites.header_footer_settings.code.head'), __('sites.header_footer_settings.code.head_help')),
                    $code('body_start', __('sites.header_footer_settings.code.body_start'), __('sites.header_footer_settings.code.body_start_help')),
                    $code('body_end', __('sites.header_footer_settings.code.body_end'), __('sites.header_footer_settings.code.body_end_help')),
                ]),
        ]);
    }
}
