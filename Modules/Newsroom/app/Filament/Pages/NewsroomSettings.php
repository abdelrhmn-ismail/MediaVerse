<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\ReviewMode;
use Modules\Newsroom\Services\NewsroomService;
use Modules\Newsroom\Services\StyleLearningService;
use Modules\Sites\Services\SiteSettingsService;
use Modules\Sites\Filament\Pages\SettingsPage;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * The AI newsroom of the selected site: on / off, review or automatic publishing, articles a day,
 * lengths per article type, style guide, and the state of the free AI providers.
 */
class NewsroomSettings extends SettingsPage
{
    use TranslatedPage;

    protected static string $lang = 'newsroom.newsroom_settings';

    protected static ?string $slug = 'newsroom-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 50;

    protected function getHeaderActions(): array
    {
        $learning = app(StyleLearningService::class);

        return [
            Action::make('styleSuggestions')
                ->label(fn (): string => trans_choice('newsroom.newsroom_settings.style_suggestions', count($learning->suggestions()), ['count' => count($learning->suggestions())]))
                ->icon(Heroicon::OutlinedLightBulb)
                ->color('warning')
                ->visible(fn (): bool => $learning->suggestions() !== [])
                ->modalHeading(__('newsroom.newsroom_settings.style_suggestions_heading'))
                ->modalDescription(__('newsroom.newsroom_settings.style_suggestions_help'))
                ->modalSubmitActionLabel(__('newsroom.newsroom_settings.add_to_style_guide'))
                ->fillForm(fn (): array => ['rules' => $learning->suggestions()])
                ->schema([
                    CheckboxList::make('rules')
                        ->hiddenLabel()
                        ->options(fn (): array => array_combine($learning->suggestions(), $learning->suggestions())),
                ])
                ->extraModalFooterActions([
                    Action::make('dismissSuggestions')
                        ->label(__('newsroom.newsroom_settings.dismiss_suggestions'))
                        ->color('gray')
                        ->cancelParentActions()
                        ->action(function () use ($learning): void {
                            $learning->dismiss();
                            $this->mount(app(SiteSettingsService::class));
                        }),
                ])
                ->action(function (array $data) use ($learning): void {
                    $added = $learning->apply(array_values((array) ($data['rules'] ?? [])));
                    $this->mount(app(SiteSettingsService::class));
                    Notification::make()->success()->title(trans_choice('newsroom.newsroom_settings.rules_added', $added, ['count' => $added]))->send();
                }),
        ];
    }

    protected function tabs(): array
    {
        return [
            Tab::make('Newsroom')->label(__('newsroom.newsroom_settings.newsroom'))->icon(Heroicon::OutlinedSparkles)->schema([
                Section::make(__('newsroom.newsroom_settings.ai_newsroom'))
                    ->description(__('newsroom.newsroom_settings.intro', ['desk' => (tenant()?->name ?? 'Site').' Desk']))
                    ->schema([
                        Toggle::make('newsroom.enabled')
                            ->label(__('newsroom.newsroom_settings.turn_ai_newsroom_site')),
                        Select::make('newsroom.mode')
                            ->label(__('newsroom.newsroom_settings.when_article_ready'))
                            ->options(ReviewMode::class)
                            ->required()
                            ->helperText(__('newsroom.newsroom_settings.start_review_first_switch_automatic_once')),
                        Grid::make(2)->schema([
                            TextInput::make('newsroom.daily_min')
                                ->label(__('newsroom.newsroom_settings.articles_day_least'))
                                ->integer()->minValue(1)->maxValue(NewsroomService::MAX_PER_DAY)->required(),
                            TextInput::make('newsroom.daily_max')
                                ->label(__('newsroom.newsroom_settings.articles_day_most'))
                                ->integer()->minValue(1)->maxValue(NewsroomService::MAX_PER_DAY)->required()
                                ->gte('newsroom.daily_min')
                                ->helperText(__('newsroom.newsroom_settings.max_help', ['max' => NewsroomService::MAX_PER_DAY])),
                            TextInput::make('newsroom.publish_from')
                                ->label(__('newsroom.newsroom_settings.publish'))
                                ->regex('/^([01]\d|2[0-3]):[0-5]\d$/')->placeholder('07:00')->required(),
                            TextInput::make('newsroom.publish_until')
                                ->label(__('newsroom.newsroom_settings.publish_until'))
                                ->regex('/^([01]\d|2[0-3]):[0-5]\d$/')->placeholder('22:00')->required()
                                ->helperText(__('newsroom.newsroom_settings.articles_spread_across_these_hours_not')),
                            TextInput::make('newsroom.region')
                                ->label(__('newsroom.newsroom_settings.country_trends'))
                                ->length(2)->placeholder(__('newsroom.newsroom_settings.us'))->required()
                                ->helperText(__('newsroom.newsroom_settings.two_letter_code_google_trends_us')),
                            TextInput::make('newsroom.more_regions')
                                ->label(__('newsroom.newsroom_settings.more_regions'))
                                ->placeholder('GB, CA, AU')
                                ->regex('/^\s*([A-Za-z]{2}\s*(,\s*[A-Za-z]{2}\s*)*)?$/')
                                ->helperText(__('newsroom.newsroom_settings.more_regions_help')),
                            TextInput::make('newsroom.fast_lane_per_day')
                                ->label(__('newsroom.newsroom_settings.fast_lane_per_day'))
                                ->integer()->minValue(0)->maxValue(10)->required()
                                ->helperText(__('newsroom.newsroom_settings.fast_lane_help')),
                            TextInput::make('newsroom.new_categories_per_day')
                                ->label(__('newsroom.newsroom_settings.new_categories_day_most'))
                                ->integer()->minValue(0)->maxValue(5)->required(),
                        ]),
                    ]),
            ]),

            Tab::make('Writing')->label(__('newsroom.newsroom_settings.writing'))->icon(Heroicon::OutlinedPencilSquare)->schema([
                Section::make(__('newsroom.newsroom_settings.length_per_article_type_words'))
                    ->description(__('newsroom.newsroom_settings.length_help', ['floor' => ArticleType::FLOOR, 'ceiling' => number_format(ArticleType::CEILING)]))
                    ->schema(array_map(fn (ArticleType $type): Grid => Grid::make(2)->schema([
                        TextInput::make("newsroom.lengths.{$type->value}.min")
                            ->label(__('newsroom.newsroom_settings.length_from', ['type' => $type->getLabel()]))
                            ->helperText(\Illuminate\Support\Str::ucfirst($type->purpose()))
                            ->integer()->minValue(ArticleType::FLOOR)->maxValue(ArticleType::CEILING)->required(),
                        TextInput::make("newsroom.lengths.{$type->value}.max")
                            ->label(__('newsroom.newsroom_settings.length_to', ['type' => $type->getLabel()]))
                            ->integer()->minValue(ArticleType::FLOOR)->maxValue(ArticleType::CEILING)->required()
                            ->gte("newsroom.lengths.{$type->value}.min"),
                    ]), ArticleType::cases())),
                Section::make(__('newsroom.newsroom_settings.style'))->schema([
                    Toggle::make('newsroom.headline_options')
                        ->label(__('newsroom.newsroom_settings.headline_options'))
                        ->helperText(__('newsroom.newsroom_settings.headline_options_help')),
                    Textarea::make('newsroom.style_guide')
                        ->label(__('newsroom.newsroom_settings.style_guide'))
                        ->rows(6)
                        ->placeholder("Tone: clear and neutral, no hype.\nReaders: everyday investors.\nSpelling: American English.")
                        ->helperText(__('newsroom.newsroom_settings.given_ai_every_article')),
                    Textarea::make('newsroom.banned_topics')
                        ->label(__('newsroom.newsroom_settings.topics_never_cover'))
                        ->rows(3)
                        ->helperText(__('newsroom.newsroom_settings.one_per_line_comma_separated')),
                ]),
                Section::make(__('newsroom.newsroom_settings.confidence'))
                    ->description(__('newsroom.newsroom_settings.confidence_help'))
                    ->schema([
                    Textarea::make('newsroom.sensitive_topics')
                        ->label(__('newsroom.newsroom_settings.sensitive_topics'))
                        ->rows(3)
                        ->helperText(__('newsroom.newsroom_settings.sensitive_topics_help')),
                    TextInput::make('newsroom.trust_after')
                        ->label(__('newsroom.newsroom_settings.trust_after'))
                        ->integer()->minValue(1)->maxValue(20)->required()
                        ->helperText(__('newsroom.newsroom_settings.trust_after_help')),
                ]),
                Section::make(__('newsroom.newsroom_settings.data_and_events'))
                    ->description(__('newsroom.newsroom_settings.data_and_events_help'))
                    ->schema([
                    CheckboxList::make('newsroom.data_articles')
                        ->label(__('newsroom.newsroom_settings.data_articles'))
                        ->options([
                            'market_close' => __('newsroom.newsroom_settings.market_close'),
                            'crypto_daily' => __('newsroom.newsroom_settings.crypto_daily'),
                        ])
                        ->helperText(__('newsroom.newsroom_settings.data_articles_help')),
                    CheckboxList::make('newsroom.event_feeds')
                        ->label(__('newsroom.newsroom_settings.event_feeds'))
                        ->options([
                            'fred' => __('newsroom.newsroom_settings.fred'),
                            'finnhub' => __('newsroom.newsroom_settings.finnhub'),
                        ])
                        ->helperText(__('newsroom.newsroom_settings.event_feeds_help')),
                ]),
            ]),

            Tab::make('Autopilot')->label(__('newsroom.newsroom_settings.autopilot'))->icon(Heroicon::OutlinedArrowPath)->schema([
                Section::make(__('newsroom.newsroom_settings.refreshes'))
                    ->description(__('newsroom.newsroom_settings.refreshes_help'))
                    ->schema([
                        Toggle::make('newsroom.refresh.enabled')
                            ->label(__('newsroom.newsroom_settings.refresh_enabled')),
                        TextInput::make('newsroom.refresh.per_day')
                            ->label(__('newsroom.newsroom_settings.refresh_per_day'))
                            ->integer()->minValue(0)->maxValue(20)->required()
                            ->helperText(__('newsroom.newsroom_settings.refresh_per_day_help')),
                    ]),
                Section::make(__('newsroom.newsroom_settings.search'))
                    ->description(__('newsroom.newsroom_settings.search_help'))
                    ->schema([
                        Toggle::make('newsroom.search.enabled')
                            ->label(__('newsroom.newsroom_settings.search_enabled')),
                        Grid::make(2)->schema([
                            TextInput::make('newsroom.search.articles_per_day')
                                ->label(__('newsroom.newsroom_settings.search_articles_per_day'))
                                ->integer()->minValue(0)->maxValue(10)->required(),
                            TextInput::make('newsroom.search.sections_per_day')
                                ->label(__('newsroom.newsroom_settings.search_sections_per_day'))
                                ->integer()->minValue(0)->maxValue(10)->required(),
                        ]),
                    ]),
                Section::make(__('newsroom.newsroom_settings.headline_tests'))
                    ->description(__('newsroom.newsroom_settings.headline_tests_help'))
                    ->schema([
                        Toggle::make('newsroom.headline_tests.enabled')
                            ->label(__('newsroom.newsroom_settings.headline_tests_enabled')),
                        Grid::make(2)->schema([
                            TextInput::make('newsroom.headline_tests.days')
                                ->label(__('newsroom.newsroom_settings.headline_test_days'))
                                ->integer()->minValue(2)->maxValue(14)->required()
                                ->helperText(__('newsroom.newsroom_settings.headline_test_days_help')),
                            TextInput::make('newsroom.headline_tests.at_once')
                                ->label(__('newsroom.newsroom_settings.headline_tests_at_once'))
                                ->integer()->minValue(0)->maxValue(20)->required(),
                        ]),
                    ]),
                Section::make(__('newsroom.newsroom_settings.brief'))
                    ->description(__('newsroom.newsroom_settings.brief_help'))
                    ->schema([
                        Toggle::make('newsroom.brief.enabled')
                            ->label(__('newsroom.newsroom_settings.brief_enabled')),
                    ]),
                Section::make(__('newsroom.newsroom_settings.alerts'))
                    ->description(__('newsroom.newsroom_settings.alerts_help'))
                    ->schema([
                        Toggle::make('newsroom.alerts.enabled')
                            ->label(__('newsroom.newsroom_settings.alerts_enabled')),
                    ]),
                Section::make(__('newsroom.newsroom_settings.seo_fix'))
                    ->description(__('newsroom.newsroom_settings.seo_fix_help'))
                    ->schema([
                        Toggle::make('newsroom.seo_fix.enabled')
                            ->label(__('newsroom.newsroom_settings.seo_fix_enabled')),
                        TextInput::make('newsroom.seo_fix.per_day')
                            ->label(__('newsroom.newsroom_settings.seo_fix_per_day'))
                            ->integer()->minValue(0)->maxValue(50)->required(),
                    ]),
            ]),

            Tab::make('AI providers')->label(__('newsroom.newsroom_settings.ai_providers'))->icon(Heroicon::OutlinedCpuChip)->schema([
                Section::make(__('newsroom.newsroom_settings.free_ai_chain'))
                    ->description(__('newsroom.newsroom_settings.shared_all_sites_keys_models_order')),
            ]),
        ];
    }
}
