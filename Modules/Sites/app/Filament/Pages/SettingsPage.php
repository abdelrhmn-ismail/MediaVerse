<?php

declare(strict_types=1);

namespace Modules\Sites\Filament\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Sites\Services\SiteSettingsService;

/**
 * A settings screen of the selected site (stored in that site's own database).
 * Each page shows some of the settings groups as tabs and saves only those groups.
 */
abstract class SettingsPage extends Page
{
    use RequiresSelectedSite;

    protected static function editorsOnly(): bool
    {
        return true;
    }

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** @return array<Tab> */
    abstract protected function tabs(): array;

    public function mount(SiteSettingsService $settings): void
    {
        $this->form->fill($settings->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make()->persistTabInQueryString()->tabs($this->tabs()),
            ]);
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
                            ->label(__('sites.settings_page.save_settings'))
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                    ])->sticky(),
                ]),
        ]);
    }

    public function save(SiteSettingsService $settings): void
    {
        $settings->save($this->form->getState());

        Notification::make()->success()->title(__('sites.settings_page.settings_saved'))->send();
    }
}
