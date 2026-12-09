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
        return Tab::make('Footer')->icon(Heroicon::OutlinedBars3BottomLeft)->schema([
            Section::make()->schema([
                Textarea::make('layout.footer_about')
                    ->label('About text')
                    ->helperText('A short line about the site, shown under its name in the footer.')
                    ->rows(3)
                    ->maxLength(500),

                TextInput::make('layout.copyright')
                    ->label('Copyright line')
                    ->helperText('{year} becomes the current year and {site} the site name.')
                    ->placeholder('© {year} {site}. All rights reserved.')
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

        return Tab::make('Custom code')->icon(Heroicon::OutlinedCodeBracket)->schema([
            Section::make()
                ->description('Added to every page of this site exactly as written. Only paste code from sources you trust.')
                ->schema([
                    $code('head', 'Inside <head>', 'Analytics, ad network and verification tags, custom <style>.'),
                    $code('body_start', 'After <body>', 'Tag manager <noscript> snippets.'),
                    $code('body_end', 'Before </body>', 'Chat widgets and other scripts that can load last.'),
                ]),
        ]);
    }
}
