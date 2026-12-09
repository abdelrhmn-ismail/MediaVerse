<?php

declare(strict_types=1);

namespace Modules\Distribution\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Modules\Core\Filament\Concerns\TranslatedPage;
use Modules\Distribution\Enums\Channel;
use Modules\Distribution\Services\DistributionService;
use Modules\Distribution\Services\PushService;
use Modules\Sites\Filament\Pages\SettingsPage;
use Modules\Sites\Services\SiteSettingsService;
use Throwable;
use UnitEnum;

/**
 * Where the selected site's new articles are posted: Telegram channel, Bluesky account, Facebook
 * page, and web push for "Developing" articles. Each channel has a Check button that saves and
 * tests the credentials without posting. Passwords and tokens are stored encrypted and never
 * shown again ("leave empty to keep").
 */
class DistributionSettings extends SettingsPage
{
    use TranslatedPage;

    protected static string $lang = 'distribution.settings';

    protected static ?string $slug = 'distribution-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 60;

    public function mount(SiteSettingsService $settings): void
    {
        $this->form->fill(['distribution' => $this->distribution()->formState()]);
    }

    public function save(SiteSettingsService $settings, bool $notify = true): void
    {
        $this->distribution()->saveSettings((array) ($this->form->getState()['distribution'] ?? []));
        $this->form->fill(['distribution' => $this->distribution()->formState()]);

        if (! $notify) {
            return;
        }

        Notification::make()->success()->title(__('sites.settings_page.settings_saved'))->send();
    }

    protected function tabs(): array
    {
        return [
            Tab::make('Channels')->label(__('distribution.settings.channels'))->icon(Heroicon::OutlinedMegaphone)->schema([
                Section::make(__('distribution.settings.what'))
                    ->description(__('distribution.settings.what_help'))
                    ->schema([
                        Radio::make('distribution.articles')
                            ->label(__('distribution.settings.articles'))
                            ->options([
                                'all' => __('distribution.settings.articles_all'),
                                'breaking' => __('distribution.settings.articles_breaking'),
                            ])
                            ->required(),
                        Textarea::make('distribution.template')
                            ->label(__('distribution.settings.template'))
                            ->rows(3)
                            ->maxLength(500)
                            ->placeholder(DistributionService::TEMPLATE)
                            ->helperText(__('distribution.settings.template_help')),
                    ]),

                Section::make(__('distribution.settings.telegram'))
                    ->description(new HtmlString(__('distribution.settings.telegram_help')))
                    ->schema([
                        Toggle::make('distribution.telegram_enabled')->label(__('distribution.settings.post_here')),
                        TextInput::make('distribution.telegram_channel')
                            ->label(__('distribution.settings.telegram_channel'))
                            ->placeholder('@financechannel')
                            ->maxLength(100)
                            ->regex('#^(@?[A-Za-z0-9_]{5,32}|-?\d{5,20}|(https?://)?t\.me/[A-Za-z0-9_]{5,32}/?)$#')
                            ->helperText(fn (): string => filled(config('newsroom.telegram.token')) ? __('distribution.settings.telegram_channel_help') : __('distribution.settings.telegram_no_bot')),
                        $this->checkButton(Channel::Telegram),
                    ]),

                Section::make(__('distribution.settings.bluesky'))
                    ->description(new HtmlString(__('distribution.settings.bluesky_help')))
                    ->schema([
                        Toggle::make('distribution.bluesky_enabled')->label(__('distribution.settings.post_here')),
                        TextInput::make('distribution.bluesky_handle')
                            ->label(__('distribution.settings.bluesky_handle'))
                            ->placeholder('finance.bsky.social')
                            ->maxLength(253),
                        $this->secret('bluesky_password', __('distribution.settings.bluesky_password'))
                            ->helperText(__('distribution.settings.bluesky_password_help')),
                        $this->checkButton(Channel::Bluesky),
                    ]),

                Section::make(__('distribution.settings.facebook'))
                    ->description(new HtmlString(__('distribution.settings.facebook_help')))
                    ->schema([
                        Toggle::make('distribution.facebook_enabled')->label(__('distribution.settings.post_here')),
                        TextInput::make('distribution.facebook_page_id')
                            ->label(__('distribution.settings.facebook_page_id'))
                            ->regex('/^\d{5,30}$/')
                            ->maxLength(30),
                        $this->secret('facebook_token', __('distribution.settings.facebook_token')),
                        $this->checkButton(Channel::Facebook),
                    ]),

                Section::make(__('distribution.settings.x'))
                    ->description(__('distribution.settings.x_help')),
            ]),

            Tab::make('Web push')->label(__('distribution.settings.push'))->icon(Heroicon::OutlinedBellAlert)->schema([
                Section::make(__('distribution.settings.push'))
                    ->description(__('distribution.settings.push_help'))
                    ->schema([
                        Toggle::make('distribution.push_enabled')->label(__('distribution.settings.push_enabled')),
                        TextEntry::make('push_state')
                            ->label(__('distribution.settings.push_state'))
                            ->state(fn (): string => app(PushService::class)->hasKeys()
                                ? trans_choice('distribution.check.push_ok', $count = app(PushService::class)->count(), ['count' => $count])
                                : __('distribution.check.push_no_keys')),
                    ]),
            ]),
        ];
    }

    /** A password field that never shows the saved value; leaving it empty keeps it. */
    protected function secret(string $name, string $label): TextInput
    {
        $saved = $this->distribution()->hasSecret($name);

        return TextInput::make('distribution.'.$name)
            ->label($label)
            ->password()
            ->revealable()
            ->autocomplete('new-password')
            ->maxLength(1000)
            ->placeholder($saved ? __('distribution.settings.secret_saved') : __('distribution.settings.secret_not_set'));
    }

    protected function checkButton(Channel $channel): Actions
    {
        return Actions::make([
            Action::make('check_'.$channel->value)
                ->label(__('distribution.settings.check'))
                ->icon(Heroicon::OutlinedBolt)
                ->color('gray')
                ->action(fn () => $this->check($channel)),
        ]);
    }

    /** Saves the form, then checks the channel's credentials (nothing is posted). */
    protected function check(Channel $channel): void
    {
        $this->save(app(SiteSettingsService::class), notify: false);

        try {
            $message = $this->distribution()->check($channel);
        } catch (Throwable $e) {
            Notification::make()->danger()->persistent()
                ->title(__('distribution.settings.check_failed', ['channel' => $channel->getLabel()]))
                ->body($e->getMessage())
                ->send();

            return;
        }

        Notification::make()->success()
            ->title(__('distribution.settings.check_ok', ['channel' => $channel->getLabel()]))
            ->body($message)
            ->send();
    }

    protected function distribution(): DistributionService
    {
        return app(DistributionService::class);
    }
}
