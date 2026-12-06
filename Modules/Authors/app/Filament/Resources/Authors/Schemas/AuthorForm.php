<?php

declare(strict_types=1);

namespace Modules\Authors\Filament\Resources\Authors\Schemas;

use Filament\Forms\Components\FileUpload;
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
use Modules\Core\Support\SiteMedia;
use Modules\Seo\Filament\SeoFields;

class AuthorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Tabs::make()->persistTabInQueryString()->tabs([
                Tab::make('Profile')->icon(Heroicon::OutlinedUserCircle)->schema([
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
                            ->helperText('Used in the author page URL. Made unique automatically.')
                            ->maxLength(120)
                            ->alphaDash(),

                        TextInput::make('job_title')->label('Job title')->placeholder('Markets Editor')->maxLength(120),

                        TextInput::make('email')->email()->maxLength(255),

                        FileUpload::make('avatar')
                            ->image()
                            ->avatar()
                            ->imageEditor()
                            ->disk(SiteMedia::DISK)
                            ->directory(fn () => SiteMedia::directory('authors'))
                            ->maxSize(2048),

                        Toggle::make('is_active')->label('Active')->default(true)->inline(false),

                        Textarea::make('bio')->rows(4)->maxLength(2000)->columnSpanFull(),
                    ]),

                    Section::make('Social profiles')->schema([
                        Grid::make(2)->schema(collect(['website' => 'Website', 'x' => 'X (Twitter)', 'linkedin' => 'LinkedIn', 'facebook' => 'Facebook', 'instagram' => 'Instagram'])
                            ->map(fn (string $label, string $key) => TextInput::make("social.{$key}")->label($label)->url()->maxLength(255))
                            ->values()
                            ->all()),
                    ]),
                ]),

                Tab::make('SEO')->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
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
