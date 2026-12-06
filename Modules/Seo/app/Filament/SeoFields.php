<?php

declare(strict_types=1);

namespace Modules\Seo\Filament;

use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Modules\Core\Support\SiteMedia;
use Modules\Seo\Enums\SchemaType;
use Modules\Seo\Services\SeoAnalyzer;
use Modules\Sites\Services\SiteSettingsService;

/**
 * The SEO part of a content form (articles, categories, tags, authors).
 *
 * Fields are stored under "seo.*" in the form state; the page passes $data['seo']
 * to its service, which saves it with SeoService.
 *
 * The other arguments name the content's own fields, used for fallbacks,
 * the Google preview and the checklist.
 */
class SeoFields
{
    /**
     * @param  Closure(Get): string  $path  public path of the item, e.g. fn (Get $get) => 'news/'.$get('slug')
     */
    public static function make(
        Closure $path,
        string $titleField = 'title',
        string $slugField = 'slug',
        ?string $descriptionField = 'excerpt',
        ?string $bodyField = 'body',
        ?string $imageField = null,
        ?string $imageAltField = null,
        bool $withSchemaType = false,
        bool $withNews = false,
    ): Tabs {
        return Tabs::make('SEO')
            ->persistTabInQueryString('seo-tab')
            ->tabs([
                self::searchTab($path, $titleField, $slugField, $descriptionField, $bodyField, $imageField, $imageAltField),
                self::socialTab(),
                self::advancedTab($withSchemaType, $withNews),
            ]);
    }

    protected static function searchTab(Closure $path, string $titleField, string $slugField, ?string $descriptionField, ?string $bodyField, ?string $imageField, ?string $imageAltField): Tab
    {
        return Tab::make('Search')->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
            View::make('seo::filament.seo-preview')
                ->viewData(function (Get $get) use ($path, $titleField, $slugField, $descriptionField, $bodyField, $imageField, $imageAltField): array {
                    $title = $get('seo.meta_title') ?: (string) $get($titleField);
                    $description = $get('seo.meta_description') ?: ($descriptionField ? (string) $get($descriptionField) : '');

                    return [
                        'title' => self::applyTitleTemplate($title),
                        'description' => Str::limit(strip_tags((string) $description), SeoAnalyzer::DESCRIPTION_MAX + 10),
                        'url' => self::previewUrl($path($get)),
                        'analysis' => app(SeoAnalyzer::class)->analyze([
                            'title' => $get($titleField),
                            'meta_title' => $get('seo.meta_title'),
                            'meta_description' => $get('seo.meta_description'),
                            'excerpt' => $descriptionField ? $get($descriptionField) : null,
                            'slug' => $get($slugField),
                            'focus_keyword' => $get('seo.focus_keyword'),
                            'body' => $bodyField ? self::html($get($bodyField)) : null,
                            'image' => $imageField ? $get($imageField) : 'n/a',
                            'image_alt' => $imageAltField ? $get($imageAltField) : 'n/a',
                        ]),
                    ];
                }),

            Grid::make(2)->schema([
                TextInput::make('seo.focus_keyword')
                    ->label('Focus keyword')
                    ->helperText('The main search phrase this page should rank for.')
                    ->live(debounce: 600)
                    ->maxLength(100),

                TagsInput::make('seo.secondary_keywords')
                    ->label('Secondary keywords')
                    ->placeholder('Add keyword'),
            ]),

            TextInput::make('seo.meta_title')
                ->label('SEO title')
                ->helperText(fn (?string $state) => self::counter($state, SeoAnalyzer::TITLE_MAX).' Empty = the title. The site name is added by the title template.')
                ->live(debounce: 600)
                ->maxLength(255),

            Textarea::make('seo.meta_description')
                ->label('Meta description')
                ->helperText(fn (?string $state) => self::counter($state, SeoAnalyzer::DESCRIPTION_MAX).' Empty = the excerpt.')
                ->rows(3)
                ->live(debounce: 600)
                ->maxLength(320),

            Grid::make(2)->schema([
                TextInput::make('seo.canonical_url')
                    ->label('Canonical URL')
                    ->helperText('Only if this content first appeared at another URL.')
                    ->url(),

                TextInput::make('seo.breadcrumb_title')
                    ->label('Breadcrumb title')
                    ->helperText('Shorter name used in breadcrumbs.')
                    ->maxLength(100),
            ]),
        ]);
    }

    protected static function socialTab(): Tab
    {
        $image = fn (string $name, string $label) => FileUpload::make($name)
            ->label($label)
            ->image()
            ->disk(SiteMedia::DISK)
            ->directory(fn () => SiteMedia::directory('seo'))
            ->maxSize(4096);

        return Tab::make('Social')->icon(Heroicon::OutlinedShare)->schema([
            Section::make('Facebook, LinkedIn, WhatsApp (Open Graph)')
                ->description('Empty fields use the SEO title, meta description and featured image.')
                ->columns(2)
                ->schema([
                    TextInput::make('seo.og_title')->label('Title')->maxLength(255),
                    Select::make('seo.og_type')->label('Type')->options(['article' => 'Article', 'website' => 'Website', 'profile' => 'Profile'])->placeholder('Automatic'),
                    Textarea::make('seo.og_description')->label('Description')->rows(2)->maxLength(320)->columnSpanFull(),
                    $image('seo.og_image', 'Image (1200×630)')->columnSpanFull(),
                ]),

            Section::make('X (Twitter)')
                ->columns(2)
                ->collapsed()
                ->schema([
                    Select::make('seo.twitter_card')->label('Card')->options(['summary_large_image' => 'Large image', 'summary' => 'Small image'])->placeholder('Large image'),
                    TextInput::make('seo.twitter_title')->label('Title')->maxLength(255),
                    Textarea::make('seo.twitter_description')->label('Description')->rows(2)->maxLength(320)->columnSpanFull(),
                    $image('seo.twitter_image', 'Image')->columnSpanFull(),
                ]),
        ]);
    }

    protected static function advancedTab(bool $withSchemaType, bool $withNews): Tab
    {
        return Tab::make('Advanced')->icon(Heroicon::OutlinedAdjustmentsHorizontal)->schema([
            Fieldset::make('Robots')->columns(3)->schema([
                Select::make('seo.robots_index')
                    ->label('Indexing')
                    ->options(['1' => 'Index', '0' => 'No index'])
                    ->placeholder('Site default'),

                Select::make('seo.robots_follow')
                    ->label('Links')
                    ->options(['1' => 'Follow', '0' => 'No follow'])
                    ->placeholder('Site default'),

                Select::make('seo.robots_max_image_preview')
                    ->label('Max image preview')
                    ->options(['none' => 'None', 'standard' => 'Standard', 'large' => 'Large'])
                    ->placeholder('Site default'),

                TextInput::make('seo.robots_max_snippet')
                    ->label('Max snippet length')
                    ->numeric()
                    ->minValue(-1)
                    ->helperText('-1 = no limit'),

                Toggle::make('seo.robots_noarchive')->label('No archive (no cached copy)')->inline(false),
                Toggle::make('seo.robots_nosnippet')->label('No snippet')->inline(false),
                Toggle::make('seo.robots_noimageindex')->label('Do not index images')->inline(false),
            ]),

            Fieldset::make('Structured data')->columns(1)->schema(array_values(array_filter([
                $withSchemaType
                    ? Select::make('seo.schema_type')->label('Schema type')->options(SchemaType::class)->placeholder('News article (default)')
                    : null,
                Textarea::make('seo.schema_custom')
                    ->label('Extra JSON-LD')
                    ->helperText('Optional. Valid JSON, merged into the generated schema (e.g. FAQ items).')
                    ->rows(5)
                    ->json(),
            ]))),

            Fieldset::make('Sitemaps')->columns(3)->schema(array_values(array_filter([
                Toggle::make('seo.sitemap_exclude')->label('Leave out of sitemaps')->inline(false),
                Select::make('seo.sitemap_priority')
                    ->label('Priority')
                    ->options(collect(range(1, 10))->mapWithKeys(fn (int $i) => [number_format($i / 10, 1) => number_format($i / 10, 1)])->all())
                    ->placeholder('Automatic'),
                Select::make('seo.sitemap_changefreq')
                    ->label('Change frequency')
                    ->options(array_combine($f = ['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'], array_map('ucfirst', $f)))
                    ->placeholder('Automatic'),
                $withNews
                    ? TagsInput::make('seo.news_keywords')->label('Google News keywords')->columnSpanFull()
                    : null,
            ]))),
        ]);
    }

    protected static function counter(?string $state, int $max): string
    {
        $length = mb_strlen((string) $state);

        return "{$length} / {$max} characters.";
    }

    protected static function applyTitleTemplate(string $title): string
    {
        if (! tenancy()->initialized) {
            return $title;
        }

        $settings = app(SiteSettingsService::class);

        return trim(strtr((string) $settings->get('seo.title_template', '%title% %separator% %site%'), [
            '%title%' => $title,
            '%site%' => (string) tenant('name'),
            '%separator%' => (string) $settings->get('seo.separator', '|'),
            '%category%' => '',
        ]));
    }

    protected static function previewUrl(string $path): string
    {
        $base = tenancy()->initialized ? (tenant()->primaryDomain() ?? 'example.com') : 'example.com';

        return $base.'/'.ltrim($path, '/');
    }

    /**
     * Rich editor state can be HTML or a TipTap JSON document; the analyzer needs HTML.
     */
    protected static function html(mixed $state): string
    {
        if (is_array($state)) {
            return \Filament\Forms\Components\RichEditor\RichContentRenderer::make($state)->toHtml();
        }

        return (string) $state;
    }
}
