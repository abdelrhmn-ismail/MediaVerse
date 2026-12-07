<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\ReviewMode;
use Modules\Newsroom\Services\AiService;
use Modules\Newsroom\Services\NewsroomService;
use Modules\Sites\Filament\Pages\SettingsPage;
use UnitEnum;

/**
 * The AI newsroom of the selected site: on / off, review or automatic publishing, articles a day,
 * lengths per article type, style guide, and the state of the free AI providers.
 */
class NewsroomSettings extends SettingsPage
{
    protected static ?string $slug = 'newsroom-settings';

    protected static ?string $title = 'Newsroom';

    protected static ?string $navigationLabel = 'Newsroom';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 50;

    protected function tabs(): array
    {
        return [
            Tab::make('Newsroom')->icon(Heroicon::OutlinedSparkles)->schema([
                Section::make('AI newsroom')
                    ->description('Finds the day\'s stories in the niche, plans them, writes and checks the articles, and saves or publishes them as the "'.(tenant()?->name ?? 'Site').' Desk" author.')
                    ->schema([
                        Toggle::make('newsroom.enabled')
                            ->label('Turn the AI newsroom on for this site'),
                        Select::make('newsroom.mode')
                            ->label('When an article is ready')
                            ->options(ReviewMode::class)
                            ->required()
                            ->helperText('Start with "Review first" and switch to automatic once the articles are good.'),
                        Grid::make(2)->schema([
                            TextInput::make('newsroom.daily_min')
                                ->label('Articles a day: at least')
                                ->integer()->minValue(1)->maxValue(NewsroomService::MAX_PER_DAY)->required(),
                            TextInput::make('newsroom.daily_max')
                                ->label('Articles a day: at most')
                                ->integer()->minValue(1)->maxValue(NewsroomService::MAX_PER_DAY)->required()
                                ->gte('newsroom.daily_min')
                                ->helperText('Up to '.NewsroomService::MAX_PER_DAY.'. Raise it slowly, week by week, while Search Console stays healthy.'),
                            TextInput::make('newsroom.publish_from')
                                ->label('Publish from')
                                ->regex('/^([01]\d|2[0-3]):[0-5]\d$/')->placeholder('07:00')->required(),
                            TextInput::make('newsroom.publish_until')
                                ->label('Publish until')
                                ->regex('/^([01]\d|2[0-3]):[0-5]\d$/')->placeholder('22:00')->required()
                                ->helperText('Articles are spread across these hours, not all at once.'),
                            TextInput::make('newsroom.region')
                                ->label('Country for trends')
                                ->length(2)->placeholder('US')->required()
                                ->helperText('Two-letter code for Google Trends (US, GB, EG, ...).'),
                            TextInput::make('newsroom.new_categories_per_day')
                                ->label('New categories a day (at most)')
                                ->integer()->minValue(0)->maxValue(5)->required(),
                        ]),
                    ]),
            ]),

            Tab::make('Writing')->icon(Heroicon::OutlinedPencilSquare)->schema([
                Section::make('Length per article type (words)')
                    ->description('Never under '.ArticleType::FLOOR.' words (thin content) or over '.number_format(ArticleType::CEILING).' (padding). Ad networks reject thin, copied or padded content, not long articles.')
                    ->schema(array_map(fn (ArticleType $type): Grid => Grid::make(2)->schema([
                        TextInput::make("newsroom.lengths.{$type->value}.min")
                            ->label("{$type->getLabel()}: from")
                            ->helperText(ucfirst($type->purpose()))
                            ->integer()->minValue(ArticleType::FLOOR)->maxValue(ArticleType::CEILING)->required(),
                        TextInput::make("newsroom.lengths.{$type->value}.max")
                            ->label("{$type->getLabel()}: to")
                            ->integer()->minValue(ArticleType::FLOOR)->maxValue(ArticleType::CEILING)->required()
                            ->gte("newsroom.lengths.{$type->value}.min"),
                    ]), ArticleType::cases())),
                Section::make('Style')->schema([
                    Textarea::make('newsroom.style_guide')
                        ->label('Style guide')
                        ->rows(6)
                        ->placeholder("Tone: clear and neutral, no hype.\nReaders: everyday investors.\nSpelling: American English.")
                        ->helperText('Given to the AI with every article.'),
                    Textarea::make('newsroom.banned_topics')
                        ->label('Topics never to cover')
                        ->rows(3)
                        ->helperText('One per line or comma separated.'),
                ]),
            ]),

            Tab::make('AI providers')->icon(Heroicon::OutlinedCpuChip)->schema([
                Section::make('Free AI chain')
                    ->description('Tried in this order; when one is used up or fails, the next one takes over. Keys and models are set in .env on the server (GROQ_API_KEY, OPENROUTER_API_KEY, GEMINI_API_KEY, ...). Shared by all sites.')
                    ->schema([
                        TextEntry::make('ai_status')
                            ->hiddenLabel()
                            ->state(fn (): HtmlString => $this->providersTable())
                            ->html(),
                    ]),
            ]),
        ];
    }

    protected function providersTable(): HtmlString
    {
        $rows = '';

        foreach (app(AiService::class)->status() as $i => $row) {
            $limit = $row['daily_requests'] > 0 ? ' / '.number_format($row['daily_requests']) : '';
            $state = match (true) {
                ! $row['configured'] => '<span style="color:#9ca3af">No key or model</span>',
                $row['resting_until'] !== null => '<span style="color:#d97706">Resting until '.e($row['resting_until']->format('H:i')).'</span>',
                default => '<span style="color:#16a34a">Ready</span>',
            };

            $rows .= '<tr style="border-top:1px solid rgba(127,127,127,.2)">'
                .'<td style="padding:6px 8px">'.($i + 1).'. '.e($row['label']).($row['free'] ? '' : ' <small>(paid)</small>').'</td>'
                .'<td style="padding:6px 8px"><code>'.e($row['model'] ?? '—').'</code></td>'
                .'<td style="padding:6px 8px">'.$state.'</td>'
                .'<td style="padding:6px 8px;text-align:right">'.number_format($row['requests']).$limit.'</td>'
                .'<td style="padding:6px 8px;text-align:right">'.number_format($row['tokens']).'</td>'
                .'</tr>'
                .($row['last_error'] ? '<tr><td></td><td colspan="4" style="padding:0 8px 6px;font-size:12px;color:#9ca3af">Last error: '.e($row['last_error']).'</td></tr>' : '');
        }

        return new HtmlString('<table style="width:100%;font-size:14px"><thead><tr style="text-align:left">'
            .'<th style="padding:6px 8px">Provider</th><th style="padding:6px 8px">Model</th><th style="padding:6px 8px">Now</th>'
            .'<th style="padding:6px 8px;text-align:right">Requests today</th><th style="padding:6px 8px;text-align:right">Tokens today</th>'
            .'</tr></thead><tbody>'.$rows.'</tbody></table>');
    }
}
