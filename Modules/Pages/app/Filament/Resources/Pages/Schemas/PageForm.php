<?php

declare(strict_types=1);

namespace Modules\Pages\Filament\Resources\Pages\Schemas;

use Modules\Core\Enums\MediaFolder;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Modules\Core\Filament\MediaUpload;
use Modules\Pages\Enums\PageStatus;
use Modules\Pages\Enums\PageTemplate;
use Modules\Seo\Filament\SeoFields;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Group::make()->columnSpan(['lg' => 2])->schema([
                Tabs::make()->persistTabInQueryString()->tabs([
                    self::contentTab(),
                    Tab::make('SEO')->label(__('pages.page_form.seo'))->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
                        SeoFields::make(
                            path: fn (Get $get): string => (string) $get('slug'),
                            titleField: 'title',
                            descriptionField: null,
                            bodyField: 'body',
                        ),
                    ]),
                ]),
            ]),

            Group::make()->columnSpan(['lg' => 1])->schema([
                self::publishSection(),
            ]),
        ]);
    }

    protected static function contentTab(): Tab
    {
        return Tab::make('Content')->label(__('pages.page_form.content'))->icon(Heroicon::OutlinedDocumentText)->schema([
            TextInput::make('title')
                ->required()
                ->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation): void {
                    if ($operation === 'create' && blank($get('slug'))) {
                        $set('slug', Str::slug((string) $state));
                    }
                }),

            TextInput::make('slug')
                ->prefix('/')
                ->helperText(__('pages.page_form.page_url_e_g_about_cannot'))
                ->maxLength(120)
                ->alphaDash()
                ->live(onBlur: true),

            MediaUpload::attachments(RichEditor::make('body'), MediaFolder::Pages)
                ->label(__('pages.page_form.text'))
                ->live(onBlur: true)
                ->toolbarButtons([
                    ['bold', 'italic', 'underline', 'strike', 'link'],
                    ['h2', 'h3'],
                    ['blockquote', 'bulletList', 'orderedList', 'horizontalRule'],
                    ['table', 'attachFiles'],
                    ['undo', 'redo'],
                ])
                ->extraInputAttributes(['style' => 'min-height: 20rem;']),
        ]);
    }

    protected static function publishSection(): Section
    {
        return Section::make(__('pages.page_form.publish'))->schema([
            Select::make('status')
                ->options(PageStatus::class)
                ->default(PageStatus::Draft)
                ->required()
                ->helperText(__('pages.page_form.draft_pages_not_site')),

            DateTimePicker::make('published_at')
                ->label(__('pages.page_form.publish_date'))
                ->seconds(false)
                ->native(false)
                ->helperText(__('pages.page_form.empty_now_when_published')),

            Select::make('template')
                ->options(PageTemplate::class)
                ->default(PageTemplate::Default)
                ->required()
                ->helperText(fn (Get $get): ?string => ($template = $get('template')) instanceof PageTemplate
                    ? $template->getDescription()
                    : PageTemplate::tryFrom((string) $template)?->getDescription())
                ->live(),
        ]);
    }
}
