<?php

declare(strict_types=1);

namespace Modules\Seo\Filament;

use Modules\Core\Enums\MediaFolder;
use Closure;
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
use Modules\Core\Filament\MediaUpload;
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
        return Tab::make('Search')->label(__('seo.seo_fields.search'))->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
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
                    ->label(__('seo.seo_fields.focus_keyword'))
                    ->helperText(__('seo.seo_fields.main_search_phrase_page_should_rank'))
                    ->live(debounce: 600)
                    ->maxLength(100),

                TagsInput::make('seo.secondary_keywords')
                    ->label(__('seo.seo_fields.secondary_keywords'))
                    ->placeholder(__('seo.seo_fields.add_keyword')),
            ]),

            TextInput::make('seo.meta_title')
                ->label(__('seo.seo_fields.seo_title'))
                ->helperText(fn (?string $state) => self::counter($state, SeoAnalyzer::TITLE_MAX).' '.__('seo.seo_fields.title_empty_help'))
                ->live(debounce: 600)
                ->maxLength(255),

            Textarea::make('seo.meta_description')
                ->label(__('seo.seo_fields.meta_description'))
                ->helperText(fn (?string $state) => self::counter($state, SeoAnalyzer::DESCRIPTION_MAX).' '.__('seo.seo_fields.description_empty_help'))
                ->rows(3)
                ->live(debounce: 600)
                ->maxLength(320),

            Grid::make(2)->schema([
                TextInput::make('seo.canonical_url')
                    ->label(__('seo.seo_fields.canonical_url'))
                    ->helperText(__('seo.seo_fields.only_if_content_first_appeared_another'))
                    ->url(),

                TextInput::make('seo.breadcrumb_title')
                    ->label(__('seo.seo_fields.breadcrumb_title'))
                    ->helperText(__('seo.seo_fields.shorter_name_used_breadcrumbs'))
                    ->maxLength(100),
            ]),
        ]);
    }

    protected static function socialTab(): Tab
    {
        $image = fn (string $name, string $label) => MediaUpload::image($name, MediaFolder::Seo)->label($label);

        return Tab::make('Social')->label(__('seo.seo_fields.social'))->icon(Heroicon::OutlinedShare)->schema([
            Section::make(__('seo.seo_fields.facebook_linkedin_whatsapp_open_graph'))
                ->description(__('seo.seo_fields.empty_fields_use_seo_title_meta'))
                ->columns(2)
                ->schema([
                    TextInput::make('seo.og_title')->label(__('seo.seo_fields.title'))->maxLength(255),
                    Select::make('seo.og_type')->label(__('seo.seo_fields.type'))->options(['article' => __('seo.options.article'), 'website' => __('seo.options.website'), 'profile' => __('seo.options.profile')])->placeholder(__('seo.seo_fields.automatic')),
                    Textarea::make('seo.og_description')->label(__('seo.seo_fields.description'))->rows(2)->maxLength(320)->columnSpanFull(),
                    $image('seo.og_image', __('seo.seo_fields.image_1200'))->columnSpanFull(),
                ]),

            Section::make(__('seo.seo_fields.x_twitter'))
                ->columns(2)
                ->collapsed()
                ->schema([
                    Select::make('seo.twitter_card')->label(__('seo.seo_fields.card'))->options(['summary_large_image' => __('seo.options.large_image'), 'summary' => __('seo.options.small_image')])->placeholder(__('seo.seo_fields.large_image')),
                    TextInput::make('seo.twitter_title')->label(__('seo.seo_fields.title'))->maxLength(255),
                    Textarea::make('seo.twitter_description')->label(__('seo.seo_fields.description'))->rows(2)->maxLength(320)->columnSpanFull(),
                    $image('seo.twitter_image', 'Image')->columnSpanFull(),
                ]),
        ]);
    }

    protected static function advancedTab(bool $withSchemaType, bool $withNews): Tab
    {
        return Tab::make('Advanced')->label(__('seo.seo_fields.advanced'))->icon(Heroicon::OutlinedAdjustmentsHorizontal)->schema([
            Fieldset::make(__('seo.seo_fields.robots'))->columns(3)->schema([
                Select::make('seo.robots_index')
                    ->label(__('seo.seo_fields.indexing'))
                    ->options(['1' => __('seo.options.index'), '0' => __('seo.options.noindex')])
                    ->placeholder(__('seo.seo_fields.site_default')),

                Select::make('seo.robots_follow')
                    ->label(__('seo.seo_fields.links'))
                    ->options(['1' => __('seo.options.follow'), '0' => __('seo.options.nofollow')])
                    ->placeholder(__('seo.seo_fields.site_default')),

                Select::make('seo.robots_max_image_preview')
                    ->label(__('seo.seo_fields.max_image_preview'))
                    ->options(['none' => __('seo.options.none'), 'standard' => __('seo.options.standard'), 'large' => __('seo.options.large')])
                    ->placeholder(__('seo.seo_fields.site_default')),

                TextInput::make('seo.robots_max_snippet')
                    ->label(__('seo.seo_fields.max_snippet_length'))
                    ->numeric()
                    ->minValue(-1)
                    ->helperText(__('seo.seo_fields.t_1_no_limit')),

                Toggle::make('seo.robots_noarchive')->label(__('seo.seo_fields.no_archive_no_cached_copy'))->inline(false),
                Toggle::make('seo.robots_nosnippet')->label(__('seo.seo_fields.no_snippet'))->inline(false),
                Toggle::make('seo.robots_noimageindex')->label(__('seo.seo_fields.do_not_index_images'))->inline(false),
            ]),

            Fieldset::make(__('seo.seo_fields.structured_data'))->columns(1)->schema(array_values(array_filter([
                $withSchemaType
                    ? Select::make('seo.schema_type')->label(__('seo.seo_fields.schema_type'))->options(SchemaType::class)->placeholder(__('seo.seo_fields.news_article_default'))
                    : null,
                Textarea::make('seo.schema_custom')
                    ->label(__('seo.seo_fields.extra_json_ld'))
                    ->helperText(__('seo.seo_fields.optional_valid_json_merged_into_generated'))
                    ->rows(5)
                    ->json(),
            ]))),

            Fieldset::make(__('seo.seo_fields.sitemaps'))->columns(3)->schema(array_values(array_filter([
                Toggle::make('seo.sitemap_exclude')->label(__('seo.seo_fields.leave_out_sitemaps'))->inline(false),
                Select::make('seo.sitemap_priority')
                    ->label(__('seo.seo_fields.priority'))
                    ->options(collect(range(1, 10))->mapWithKeys(fn (int $i) => [number_format($i / 10, 1) => number_format($i / 10, 1)])->all())
                    ->placeholder(__('seo.seo_fields.automatic')),
                Select::make('seo.sitemap_changefreq')
                    ->label(__('seo.seo_fields.change_frequency'))
                    ->options(array_combine($f = ['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'], array_map(fn (string $v): string => __('seo.options.freq.'.$v), $f)))
                    ->placeholder(__('seo.seo_fields.automatic')),
                $withNews
                    ? TagsInput::make('seo.news_keywords')->label(__('seo.seo_fields.google_news_keywords'))->columnSpanFull()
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
