<?php

declare(strict_types=1);

namespace Modules\Media\Filament\Resources\Media\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Modules\Articles\Filament\Resources\Articles\ArticleResource;
use Modules\Articles\Filament\Resources\Categories\CategoryResource;
use Modules\Articles\Filament\Resources\Tags\TagResource;
use Modules\Authors\Filament\Resources\Authors\AuthorResource;
use Modules\Media\Models\Media;
use Modules\Media\Services\MediaLibraryService;
use Modules\Media\Support\MediaUsage;
use Modules\Pages\Filament\Resources\Pages\PageResource;
use Modules\Seo\Filament\Pages\SeoSettings;
use Modules\Sites\Filament\Pages\SiteSettings;

/** Edit a library file: its texts, a preview, its URL and where it is used. */
class MediaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Group::make()->columnSpan(['lg' => 2])->schema([
                Section::make('Texts')->schema([
                    TextInput::make('title')
                        ->helperText('For finding the file in the library.')
                        ->maxLength(255),

                    TextInput::make('alt')
                        ->label('Alt text')
                        ->helperText('Describe the image for screen readers and image search. Filled in when the image is picked for an article.')
                        ->maxLength(255),

                    Textarea::make('caption')->rows(2)->maxLength(255),

                    TextInput::make('credit')->placeholder('Photo: Reuters')->maxLength(255),
                ]),

                Section::make('Where used')
                    ->icon(Heroicon::OutlinedLink)
                    ->schema([
                        TextEntry::make('usages')
                            ->hiddenLabel()
                            ->state(fn (Media $record): HtmlString => self::usageList($record))
                            ->html(),
                    ]),
            ]),

            Section::make('File')->columnSpan(['lg' => 1])->schema([
                ImageEntry::make('preview')
                    ->hiddenLabel()
                    ->state(fn (Media $record): ?string => $record->url())
                    ->imageWidth('100%')
                    ->imageHeight('auto')
                    ->extraImgAttributes(['style' => 'max-height: 20rem; object-fit: contain; border-radius: 0.5rem;'])
                    ->visible(fn (?Media $record): bool => (bool) $record?->isImage()),

                TextEntry::make('url')
                    ->label('URL')
                    ->state(fn (Media $record): ?string => $record->url())
                    ->copyable()
                    ->copyMessage('URL copied')
                    ->url(fn (Media $record): ?string => $record->url(), shouldOpenInNewTab: true)
                    ->extraAttributes(['style' => 'word-break: break-all;']),

                TextEntry::make('mime')->label('Type'),

                TextEntry::make('dimensions')
                    ->state(fn (Media $record): ?string => $record->dimensions())
                    ->placeholder('—'),

                TextEntry::make('size')
                    ->state(fn (Media $record): string => Number::fileSize($record->size, precision: 1)),

                TextEntry::make('folder')->placeholder('—'),

                TextEntry::make('created_at')->label('Uploaded')->dateTime(),
            ]),
        ]);
    }

    /** The usages as links to the items, or a note that the file is not used. */
    protected static function usageList(Media $record): HtmlString
    {
        $usages = app(MediaLibraryService::class)->usages($record->path);

        if ($usages === []) {
            return new HtmlString('<span style="color: var(--gray-500)">Not used anywhere. The file can be deleted safely.</span>');
        }

        $items = array_map(function (MediaUsage $usage): string {
            $url = self::usageUrl($usage);
            $label = e($usage->label);
            $link = $url !== null ? '<a href="'.e($url).'" style="text-decoration: underline">'.$label.'</a>' : $label;

            return '<li>'.e($usage->typeLabel()).': '.$link.' <span style="color: var(--gray-500)">('.e($usage->fieldLabel()).')</span></li>';
        }, $usages);

        return new HtmlString('<ul style="display: grid; gap: 0.25rem; list-style: disc; padding-left: 1.25rem">'.implode('', $items).'</ul>');
    }

    protected static function usageUrl(MediaUsage $usage): ?string
    {
        return match ($usage->type) {
            MediaUsage::ARTICLE => ArticleResource::getUrl('edit', ['record' => $usage->id]),
            MediaUsage::PAGE => PageResource::getUrl('edit', ['record' => $usage->id]),
            MediaUsage::CATEGORY => CategoryResource::getUrl('edit', ['record' => $usage->id]),
            MediaUsage::TAG => TagResource::getUrl('edit', ['record' => $usage->id]),
            MediaUsage::AUTHOR => AuthorResource::getUrl('edit', ['record' => $usage->id]),
            MediaUsage::SETTING => str_starts_with($usage->field, 'seo.') ? SeoSettings::getUrl() : SiteSettings::getUrl(),
            default => null,
        };
    }
}
