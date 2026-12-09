<?php

declare(strict_types=1);

namespace Modules\Pages\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Pages\Enums\MenuItemType;
use Modules\Pages\Enums\MenuLocation;
use Modules\Pages\Services\MenuService;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * The site's header and footer menus, each edited as one list of links (drag to reorder).
 * Header links can have sub-links (a dropdown). Saved through MenuService.
 */
class Navigation extends Page
{
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'pages.navigation';

    protected static ?string $slug = 'navigation';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static string|UnitEnum|null $navigationGroup = null;

    /** Right after Home (-2), before Pages (0). */
    protected static ?int $navigationSort = -1;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** Picker options, loaded once per request. @var array{category: array<int, string>, page: array<int, string>}|null */
    protected ?array $options = null;

    public function mount(MenuService $menus): void
    {
        $this->form->fill([
            MenuLocation::Header->value => $menus->formState(MenuLocation::Header),
            MenuLocation::Footer->value => $menus->formState(MenuLocation::Footer),
        ]);
    }

    public function getSubheading(): ?string
    {
        return 'The links in the site header and footer. A menu with no links shows the main categories.';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                $this->menuSection(MenuLocation::Header, 'The main menu under the site name. A link can have sub-links, shown as a dropdown.'),
                $this->menuSection(MenuLocation::Footer, 'Links in the site footer, e.g. About, Contact, Privacy policy.'),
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
                            ->label('Save menus')
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                    ])->sticky(),
                ]),
        ]);
    }

    public function save(MenuService $menus): void
    {
        $state = $this->form->getState();

        try {
            $menus->saveAll([
                MenuLocation::Header->value => $state[MenuLocation::Header->value] ?? [],
                MenuLocation::Footer->value => $state[MenuLocation::Footer->value] ?? [],
            ]);
        } catch (ValidationException $e) {
            // Row keys from the service ("header.0.url") are positions; the repeater uses its own item keys.
            Notification::make()->danger()->title('Menus not saved')->body(collect($e->errors())->flatten()->first())->send();

            return;
        }

        $this->mount($menus);

        Notification::make()->success()->title('Menus saved')->send();
    }

    protected function menuSection(MenuLocation $location, string $description): Section
    {
        $links = $this->linksRepeater($location->value, 'Add link');

        if ($location->allowsChildren()) {
            $links->schema([
                ...$this->linkFields(),
                $this->linksRepeater('children', 'Add sub-link')
                    ->label('Sub-links')
                    ->schema($this->linkFields())
                    ->collapsed()
                    ->columnSpanFull(),
            ]);
        } else {
            $links->schema($this->linkFields());
        }

        return Section::make($location->getLabel())
            ->description($description)
            ->icon($location === MenuLocation::Header ? Heroicon::OutlinedBars3 : Heroicon::OutlinedBars3BottomLeft)
            ->schema([$links]);
    }

    protected function linksRepeater(string $name, string $addLabel): Repeater
    {
        return Repeater::make($name)
            ->hiddenLabel($name !== 'children')
            ->addActionLabel($addLabel)
            ->defaultItems(0)
            ->reorderable()
            ->collapsible()
            ->cloneable()
            ->columns(2)
            ->itemLabel(fn (array $state): string => $this->itemLabel($state));
    }

    /** @return array<\Filament\Schemas\Components\Component|\Filament\Forms\Components\Field> */
    protected function linkFields(): array
    {
        return [
            Select::make('type')
                ->label('Links to')
                ->options(MenuItemType::class)
                ->default(MenuItemType::Category->value)
                ->required()
                ->live(),

            TextInput::make('label')
                ->helperText(fn (Get $get): string => $this->type($get) === MenuItemType::Url ? 'Shown in the menu.' : 'Empty = the category name or page title.')
                ->required(fn (Get $get): bool => $this->type($get) === MenuItemType::Url)
                ->maxLength(100)
                ->live(onBlur: true),

            Select::make('category_id')
                ->label('Category')
                ->options(fn (): array => $this->options('category'))
                ->searchable()
                ->required(fn (Get $get): bool => $this->type($get) === MenuItemType::Category)
                ->visible(fn (Get $get): bool => $this->type($get) === MenuItemType::Category),

            Select::make('page_id')
                ->label('Page')
                ->options(fn (): array => $this->options('page'))
                ->searchable()
                ->required(fn (Get $get): bool => $this->type($get) === MenuItemType::Page)
                ->visible(fn (Get $get): bool => $this->type($get) === MenuItemType::Page),

            TextInput::make('url')
                ->label('URL')
                ->placeholder('https://… or /path')
                ->maxLength(2048)
                ->required(fn (Get $get): bool => $this->type($get) === MenuItemType::Url)
                ->visible(fn (Get $get): bool => $this->type($get) === MenuItemType::Url),

            Grid::make(2)->columnSpanFull()->schema([
                Toggle::make('open_in_new_tab')->label('Open in a new tab'),
                Toggle::make('is_active')->label('Shown')->default(true),
            ]),
        ];
    }

    /** @return array<int, string> */
    protected function options(string $kind): array
    {
        $menus = app(MenuService::class);

        $this->options ??= ['category' => $menus->categoryOptions(), 'page' => $menus->pageOptions()];

        return $this->options[$kind];
    }

    protected function type(Get $get): ?MenuItemType
    {
        $type = $get('type');

        return $type instanceof MenuItemType ? $type : MenuItemType::tryFrom((string) $type);
    }

    /** @param  array<string, mixed>  $state */
    protected function itemLabel(array $state): string
    {
        $label = trim((string) ($state['label'] ?? ''));
        $type = $state['type'] ?? null;
        $type = $type instanceof MenuItemType ? $type : MenuItemType::tryFrom((string) $type);

        $target = match ($type) {
            MenuItemType::Category => $this->options('category')[(int) ($state['category_id'] ?? 0)] ?? null,
            MenuItemType::Page => $this->options('page')[(int) ($state['page_id'] ?? 0)] ?? null,
            MenuItemType::Url => $state['url'] ?? null,
            default => null,
        };

        $text = $label !== '' ? $label : ($target ?? 'New link');

        if (! ($state['is_active'] ?? true)) {
            $text .= ' (hidden)';
        }

        return $type !== null && $target !== null && $label !== '' ? "{$text} · {$type->getLabel()}: {$target}" : $text;
    }
}
