<?php

declare(strict_types=1);

namespace Modules\Authors\Filament\Resources\Authors\Schemas;

use Modules\Core\Enums\MediaFolder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Modules\Core\Filament\MediaUpload;
use Modules\Media\Filament\LibraryPicker;
use Modules\Seo\Filament\SeoFields;

class AuthorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Tabs::make()->persistTabInQueryString()->tabs([
                Tab::make('Profile')->label(__('authors.author_form.profile'))->icon(Heroicon::OutlinedUserCircle)->schema([
                    Section::make()->columns(2)->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(120)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation): void {
                                if ($operation === 'create' && blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),

                        TextInput::make('slug')
                            ->helperText(__('authors.author_form.used_author_page_url_made_unique'))
                            ->maxLength(120)
                            ->alphaDash(),

                        TextInput::make('job_title')->label(__('authors.author_form.job_title'))->placeholder(__('authors.author_form.markets_editor'))->maxLength(120),

                        TextInput::make('email')->email()->maxLength(255),

                        LibraryPicker::on(MediaUpload::image('avatar', MediaFolder::Authors, name: fn (Get $get) => $get('name'))
                            ->avatar()
                            ->imageEditor()),

                        Toggle::make('is_active')->label(__('authors.author_form.active'))->default(true)->inline(false),

                        Textarea::make('bio')->rows(4)->maxLength(2000)->columnSpanFull(),
                    ]),

                    Section::make(__('authors.author_form.social_profiles'))->schema([
                        Grid::make(2)->schema(collect(['website' => 'Website', 'x' => 'X (Twitter)', 'linkedin' => 'LinkedIn', 'facebook' => 'Facebook', 'instagram' => 'Instagram'])
                            ->map(fn (string $label, string $key) => TextInput::make("social.{$key}")->label($label)->url()->maxLength(255))
                            ->values()
                            ->all()),
                    ]),
                ]),

                Tab::make('SEO')->label(__('authors.author_form.seo'))->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
                    SeoFields::make(
                        path: fn (Get $get) => 'author/'.$get('slug'),
                        titleField: 'name',
                        descriptionField: 'bio',
                        bodyField: null,
                    ),
                ]),
            ]),
        ]);
    }
}
