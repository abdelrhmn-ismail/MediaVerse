<?php

declare(strict_types=1);

namespace Modules\Sites\Filament\Resources\Sites\Schemas;

use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\Core\Enums\SiteNiche;
use Modules\Core\Enums\SiteStatus;
use Modules\Core\Support\Themes;
use Modules\Sites\Services\SiteService;

class SiteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components(self::sections());
    }

    /**
     * Central data only (the site record and its domains). Branding, contact and SEO
     * live in the site's own database: see the "Site settings" page.
     *
     * @return array<\Filament\Schemas\Components\Component>
     */
    protected static function sections(): array
    {
        return [
            Section::make(__('sites.site_form.site'))
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(100),

                    TextInput::make('id')
                        ->label(__('sites.site_form.site_id'))
                        ->helperText(__('sites.site_form.lowercase_letters_numbers_underscores_used_datab'))
                        ->required()
                        ->maxLength(30)
                        ->regex('/^[a-z][a-z0-9_]*$/')
                        ->unique(ignoreRecord: true)
                        ->disabledOn('edit')
                        ->dehydrated(fn (string $operation) => $operation === 'create'),

                    Select::make('niche')
                        ->options(SiteNiche::class)
                        ->required(),

                    Select::make('theme')
                        ->options(fn () => Themes::options())
                        ->required()
                        ->in(fn () => array_keys(Themes::options())),

                    Select::make('status')
                        ->options(SiteStatus::class)
                        ->default(SiteStatus::Draft)
                        ->required()
                        ->helperText(__('sites.site_form.draft_sites_hidden_public_maintenance_shows')),
                ]),

            Section::make(__('sites.site_form.domains'))
                ->description(__('sites.site_form.every_domain_listed_here_opens_site'))
                ->schema([
                    // Saved by SiteService (not a Filament relationship), see CreateSite / EditSite.
                    Repeater::make('domains')
                        ->hiddenLabel()
                        ->simple(
                            TextInput::make('domain')
                                ->required()
                                ->maxLength(255)
                                ->regex('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/')
                                ->notIn(fn () => config('tenancy.central_domains'))
                                ->distinct()
                                ->rule(fn ($livewire) => function (string $attribute, mixed $value, Closure $fail) use ($livewire): void {
                                    if (app(SiteService::class)->domainIsTaken((string) $value, data_get($livewire, 'record.id'))) {
                                        $fail(__('sites.site_form.domain_taken'));
                                    }
                                })
                                ->placeholder(__('sites.site_form.finance_mediaverse_localhost')),
                        )
                        ->minItems(1)
                        ->defaultItems(1)
                        ->reorderable(false)
                        ->addActionLabel(__('sites.site_form.add_domain')),
                ]),
        ];
    }
}
