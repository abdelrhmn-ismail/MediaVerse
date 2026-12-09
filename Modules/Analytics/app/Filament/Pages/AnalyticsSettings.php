<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Pages;

use BackedEnum;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Modules\Sites\Filament\Pages\SettingsPage;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * The weekly analytics email of the selected site (sent by analytics:weekly-report, WeeklyReportService):
 * on / off, and who gets it.
 */
class AnalyticsSettings extends SettingsPage
{
    use TranslatedPage;

    protected static string $lang = 'analytics.analytics_settings';

    protected static ?string $slug = 'analytics-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 45;

    protected function tabs(): array
    {
        return [
            Tab::make('Weekly email')->icon(Heroicon::OutlinedEnvelope)->schema([
                Section::make('Weekly analytics email')
                    ->description('Every Monday morning: last week\'s visitors, top articles, sources and countries, compared with the week before.')
                    ->schema([
                        Toggle::make('analytics.weekly_report')
                            ->label('Send the weekly email for this site'),
                        TextInput::make('analytics.weekly_report_emails')
                            ->label('Send to')
                            ->helperText('Email addresses separated by commas. Empty: every Super Admin and Editor.')
                            ->placeholder('editor@example.com, owner@example.com')
                            ->maxLength(1000)
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                foreach (array_filter(array_map('trim', explode(',', (string) $value))) as $email) {
                                    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                                        $fail("\"{$email}\" is not a valid email address.");

                                        return;
                                    }
                                }
                            }),
                    ]),
            ]),
        ];
    }
}
