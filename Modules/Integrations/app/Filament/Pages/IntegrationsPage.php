<?php

declare(strict_types=1);

namespace Modules\Integrations\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Modules\Integrations\Enums\IntegrationGroup;
use Modules\Integrations\Services\IntegrationService;
use Modules\Integrations\Support\Integration;
use UnitEnum;

/**
 * One section of the Integrations menu (AI, Storage, Email, ...): one tab per service, each with
 * its fields, a Test button and its last test result. Super admins only.
 */
abstract class IntegrationsPage extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Integrations';

    /** @var array<string, mixed> */
    public ?array $data = [];

    abstract public static function group(): IntegrationGroup;

    public static function getNavigationLabel(): string
    {
        return static::group()->getLabel();
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return static::group()->icon();
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return 'integrations/'.static::group()->value;
    }

    public function getTitle(): string|Htmlable
    {
        return static::group()->getLabel();
    }

    public function getSubheading(): string|Htmlable|null
    {
        return static::group()->description();
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    protected function service(): IntegrationService
    {
        return app(IntegrationService::class);
    }

    /** @return array<string, Integration> */
    protected function integrations(): array
    {
        return $this->service()->inGroup(static::group());
    }

    public function mount(): void
    {
        $this->fillForm();
    }

    protected function fillForm(): void
    {
        $state = [];

        foreach (array_keys($this->integrations()) as $key) {
            $state[$key] = $this->service()->formState($key);
        }

        $this->form->fill($state);
    }

    public function form(Schema $schema): Schema
    {
        $tabs = [];

        foreach ($this->integrations() as $key => $integration) {
            $tabs[] = Tab::make($integration->label())
                ->badge(fn (): string => $this->service()->status($key)->getLabel())
                ->badgeColor(fn (): string => $this->service()->status($key)->getColor())
                ->schema([
                    Section::make()
                        ->description($integration->description())
                        ->statePath($key)
                        ->schema([
                            ...$integration->fields($this->service()->saved($key)),
                            TextEntry::make("{$key}__last_test")
                                ->label(__('integrations.integrations_page.last_test'))
                                ->state(fn (): HtmlString => $this->lastTest($key)),
                            Actions::make([
                                Action::make("test_{$key}")
                                    ->label(__('integrations.integrations_page.save_test'))
                                    ->icon(Heroicon::OutlinedBolt)
                                    ->action(fn () => $this->testIntegration($key)),
                                Action::make("clear_{$key}")
                                    ->label(__('integrations.integrations_page.remove_saved_settings'))
                                    ->icon(Heroicon::OutlinedTrash)
                                    ->color('danger')
                                    ->link()
                                    ->requiresConfirmation()
                                    ->modalDescription(__('integrations.common.clear_confirm', ['name' => $integration->label()]))
                                    ->visible(fn (): bool => $this->service()->saved($key) !== [])
                                    ->action(fn () => $this->clearIntegration($key)),
                            ]),
                        ]),
                    ...$this->afterFields($key),
                ]);
        }

        return $schema
            ->statePath('data')
            ->components([
                Tabs::make()->persistTabInQueryString()->tabs($tabs),
            ]);
    }

    /**
     * Extra blocks under a tab's fields (e.g. today's AI usage).
     *
     * @return array<\Filament\Schemas\Components\Component>
     */
    protected function afterFields(string $key): array
    {
        return [];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label(__('integrations.integrations_page.save'))
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                    ])->sticky(),
                ]),
        ]);
    }

    public function save(bool $notify = true): void
    {
        $state = $this->form->getState();
        $changed = false;

        foreach (array_keys($this->integrations()) as $key) {
            $changed = $this->service()->save($key, (array) ($state[$key] ?? []), auth()->id()) || $changed;
        }

        if ($changed) {
            $this->service()->restartWorkers();
        }

        $this->fillForm();

        if ($notify) {
            Notification::make()->success()->title($changed ? __('integrations.common.saved') : __('integrations.common.nothing_changed'))->send();
        }
    }

    public function testIntegration(string $key): void
    {
        $this->save(notify: false);

        $result = $this->service()->test($key);

        Notification::make()
            ->title(__($result->ok ? 'integrations.common.works' : 'integrations.common.failed', ['name' => $this->integrations()[$key]->label()]))
            ->body($result->message)
            ->status($result->ok ? 'success' : 'danger')
            ->persistent(! $result->ok)
            ->send();
    }

    public function clearIntegration(string $key): void
    {
        $this->service()->clear($key);
        $this->service()->restartWorkers();
        $this->fillForm();

        Notification::make()->success()->title(__('integrations.common.removed', ['name' => $this->integrations()[$key]->label()]))->send();
    }

    protected function lastTest(string $key): HtmlString
    {
        $status = $this->service()->status($key);
        $test = $this->service()->lastTest($key);
        $when = $test['tested_at'] ? ' · '.e($test['tested_at']->diffForHumans()) : '';
        $message = $test['message'] ? '<br><span style="color:#6b7280">'.e($test['message']).'</span>' : '';

        return new HtmlString('<span style="color:'.$status->hex().';font-weight:600">'.e($status->getLabel()).'</span>'.$when.$message);
    }
}
