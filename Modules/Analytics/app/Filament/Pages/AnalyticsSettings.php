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
            Tab::make('Weekly email')->label(__('analytics.analytics_settings.weekly_email'))->icon(Heroicon::OutlinedEnvelope)->schema([
                Section::make(__('analytics.analytics_settings.weekly_analytics_email'))
                    ->description(__('analytics.analytics_settings.every_monday_morning_last_week_s'))
                    ->schema([
                        Toggle::make('analytics.weekly_report')
                            ->label(__('analytics.analytics_settings.send_weekly_email_site')),
                        TextInput::make('analytics.weekly_report_emails')
                            ->label(__('analytics.analytics_settings.send'))
                            ->helperText(__('analytics.analytics_settings.email_addresses_separated_commas_empty_every'))
                            ->placeholder(__('analytics.analytics_settings.editor_example_com_owner_example_com'))
                            ->maxLength(1000)
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                foreach (array_filter(array_map('trim', explode(',', (string) $value))) as $email) {
                                    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                                        $fail(__('analytics.analytics_settings.invalid_email', ['email' => $email]));

                                        return;
                                    }
                                }
                            }),
                    ]),
            ]),
        ];
    }
}
