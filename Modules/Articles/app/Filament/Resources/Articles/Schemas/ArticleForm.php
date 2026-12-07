<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Resources\Articles\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Articles\Repositories\Contracts\TagRepositoryInterface;
use Modules\Articles\Services\TagService;
use Modules\Authors\Repositories\Contracts\AuthorRepositoryInterface;
use Modules\Core\Filament\MediaUpload;
use Modules\Media\Filament\LibraryPicker;
use Modules\Seo\Filament\SeoFields;

class ArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Group::make()->columnSpan(['lg' => 2])->schema([
                Tabs::make()->persistTabInQueryString()->tabs([
                    self::contentTab(),
                    self::mediaTab(),
                    Tab::make('SEO')->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
                        SeoFields::make(
                            path: fn (Get $get) => self::previewPath($get),
                            titleField: 'title',
                            descriptionField: 'excerpt',
                            bodyField: 'body',
                            imageField: 'featured_image',
                            imageAltField: 'featured_image_alt',
                            withSchemaType: true,
                            withNews: true,
                        ),
                    ]),
                ]),
            ]),

            Group::make()->columnSpan(['lg' => 1])->schema([
                self::publishSection(),
                self::organizeSection(),
                self::flagsSection(),
                self::statsSection(),
            ]),
        ]);
    }

    protected static function contentTab(): Tab
    {
        return Tab::make('Content')->icon(Heroicon::OutlinedDocumentText)->schema([
            TextInput::make('title')
                ->required()
                ->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation): void {
                    if ($operation === 'create' && blank($get('slug'))) {
                        $set('slug', Str::slug((string) $state));
                    }
                }),

            TextInput::make('subtitle')->maxLength(255),

            TextInput::make('slug')
                ->helperText('The end of the article URL. Made unique automatically.')
                ->maxLength(150)
                ->alphaDash()
                ->live(onBlur: true),

            Textarea::make('excerpt')
                ->helperText('Short summary for article cards and the default meta description.')
                ->rows(3)
                ->maxLength(500)
                ->live(onBlur: true),

            MediaUpload::attachments(RichEditor::make('body'), fn () => 'articles/content/'.now()->format('Y/m'))
                ->label('Article')
                ->required()
                ->live(onBlur: true)
                ->toolbarButtons([
                    ['bold', 'italic', 'underline', 'strike', 'link'],
                    ['h2', 'h3'],
                    ['blockquote', 'bulletList', 'orderedList', 'horizontalRule'],
                    ['table', 'attachFiles'],
                    ['undo', 'redo'],
                ])
                ->extraInputAttributes(['style' => 'min-height: 24rem;']),
        ]);
    }

    protected static function mediaTab(): Tab
    {
        return Tab::make('Featured image')->icon(Heroicon::OutlinedPhoto)->schema([
            // Saved as WebP, named after the article title (SEO), on the media disk; or picked from the
            // media library, which also fills the alt text, caption and credit saved with the image.
            LibraryPicker::on(
                MediaUpload::image('featured_image', fn () => 'articles/'.now()->format('Y/m'), name: fn (Get $get) => $get('title'))
                    ->label('Image')
                    ->imageEditor()
                    ->imageEditorAspectRatioOptions(['16:9', '4:3', '1:1'])
                    ->helperText('At least 1200 px wide, so it looks sharp in Google Discover and social shares. Saved as WebP and named after the title.')
                    ->live(),
                fill: ['alt' => 'featured_image_alt', 'caption' => 'featured_image_caption', 'credit' => 'featured_image_credit'],
            ),

            TextInput::make('featured_image_alt')
                ->label('Alt text')
                ->helperText('Describe the image for screen readers and image search. Required to publish an article with an image.')
                // Image SEO (also enforced by ArticleService): published or scheduled articles need it.
                ->required(fn (Get $get): bool => filled($get('featured_image'))
                    && in_array($get('status') instanceof ArticleStatus ? $get('status') : ArticleStatus::tryFrom((string) $get('status')), [ArticleStatus::Published, ArticleStatus::Scheduled], true))
                ->maxLength(255)
                ->live(onBlur: true),

            Grid::make(2)->schema([
                TextInput::make('featured_image_caption')->label('Caption')->maxLength(255),
                TextInput::make('featured_image_credit')->label('Credit')->placeholder('Photo: Reuters')->maxLength(255),
            ]),
        ]);
    }

    protected static function publishSection(): Section
    {
        return Section::make('Publish')->schema([
            // Writers can only save a draft or send it for review.
            Select::make('status')
                ->options(fn (): array => collect(auth()->user()?->canPublish() ? ArticleStatus::cases() : ArticleStatus::forWriters())
                    ->mapWithKeys(fn (ArticleStatus $status) => [$status->value => $status->getLabel()])
                    ->all())
                ->default(ArticleStatus::Draft)
                ->required()
                ->live(),

            DateTimePicker::make('published_at')
                ->label(fn (Get $get) => self::status($get) === ArticleStatus::Scheduled ? 'Publish at' : 'Publish date')
                ->seconds(false)
                ->native(false)
                ->required(fn (Get $get) => self::status($get) === ArticleStatus::Scheduled)
                ->helperText(fn (Get $get) => match (self::status($get)) {
                    ArticleStatus::Scheduled => 'The article goes live automatically at this time.',
                    ArticleStatus::Published => 'Empty = now. A future date schedules the article.',
                    default => null,
                }),
        ]);
    }

    protected static function organizeSection(): Section
    {
        return Section::make('Organize')->schema([
            Select::make('category_id')
                ->label('Category')
                ->required()
                ->searchable()
                ->options(fn () => self::categoryOptions())
                ->live(),

            Select::make('author_id')
                ->label('Author')
                ->searchable()
                ->options(fn () => app(AuthorRepositoryInterface::class)->active()->pluck('name', 'id')),

            Select::make('tags')
                ->multiple()
                ->searchable()
                ->options(fn () => app(TagRepositoryInterface::class)->all()->sortBy('name')->pluck('name', 'id'))
                ->createOptionForm([
                    TextInput::make('name')->required()->maxLength(100),
                ])
                ->createOptionUsing(fn (array $data): int => app(TagService::class)->create($data)->id),
        ]);
    }

    protected static function flagsSection(): Section
    {
        return Section::make('Highlight')->columns(2)->schema([
            Toggle::make('is_featured')->label('Featured'),
            Toggle::make('is_breaking')->label('Breaking'),
            Toggle::make('is_sponsored')->label('Sponsored'),
            Toggle::make('allow_comments')
                ->label('Comments')
                ->helperText('Readers can comment on this post (when comments are on in the site settings).')
                ->default(true),
        ]);
    }

    protected static function statsSection(): Section
    {
        return Section::make('Details')
            ->columns(2)
            ->visibleOn('edit')
            ->schema([
                TextEntry::make('word_count')->label('Words'),
                TextEntry::make('reading_time')->label('Reading time')->suffix(' min'),
                TextEntry::make('views_count')->label('Views')->numeric(),
                TextEntry::make('updated_at')->label('Last saved')->since(),
            ]);
    }

    /**
     * Grouped options: each main category with its sub-categories.
     *
     * @return array<string, array<int, string>>
     */
    protected static function categoryOptions(): array
    {
        return app(CategoryRepositoryInterface::class)->tree()
            ->mapWithKeys(fn ($main) => [
                $main->name => [$main->id => $main->name] + $main->children->mapWithKeys(fn ($sub) => [$sub->id => $main->name.' › '.$sub->name])->all(),
            ])
            ->all();
    }

    protected static function previewPath(Get $get): string
    {
        $category = filled($get('category_id'))
            ? app(CategoryRepositoryInterface::class)->find((int) $get('category_id'))
            : null;

        return ($category ? $category->path().'/' : '').($get('slug') ?: Str::slug((string) $get('title')));
    }

    protected static function status(Get $get): ?ArticleStatus
    {
        $status = $get('status');

        return $status instanceof ArticleStatus ? $status : ArticleStatus::tryFrom((string) $status);
    }
}
