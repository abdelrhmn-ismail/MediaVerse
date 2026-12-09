<?php

declare(strict_types=1);

namespace Modules\Media\Filament;

use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Media\Models\Media;
use Modules\Media\Services\MediaLibraryService;

/**
 * "Choose from library" for an image upload field: a modal with a searchable list of the
 * site's library images (with thumbnails) that puts the chosen image in the field.
 *
 *   LibraryPicker::on(MediaUpload::image('image', MediaFolder::Categories))
 *   LibraryPicker::on(MediaUpload::image('featured_image', ...), fill: ['alt' => 'featured_image_alt'])
 *
 * $fill copies the image's texts (alt, caption, credit) to sibling fields of the form.
 */
class LibraryPicker
{
    public const ACTION = 'chooseFromLibrary';

    /** @param  array<'alt'|'caption'|'credit', string>  $fill  media text => form field */
    public static function on(FileUpload $field, array $fill = []): FileUpload
    {
        return $field->hintAction(self::action($fill));
    }

    /** @param  array<'alt'|'caption'|'credit', string>  $fill */
    public static function action(array $fill = []): Action
    {
        return Action::make(self::ACTION)
            ->label(__('media.library_picker.choose_library'))
            ->icon(Heroicon::OutlinedPhoto)
            ->modalHeading(__('media.library_picker.choose_media_library'))
            ->modalDescription(__('media.library_picker.newest_images_listed_type_search_title'))
            ->modalSubmitActionLabel(__('media.library_picker.use_image'))
            ->modalWidth('2xl')
            ->schema([
                Select::make('path')
                    ->label(__('media.library_picker.image'))
                    ->required()
                    ->searchable()
                    ->allowHtml()
                    ->native(false)
                    ->options(fn (): array => self::options(app(MediaLibraryService::class)->images()))
                    ->getSearchResultsUsing(fn (string $search): array => self::options(app(MediaLibraryService::class)->images($search)))
                    ->getOptionLabelUsing(fn ($value): ?string => ($media = app(MediaLibraryService::class)->findByPath((string) $value)) ? self::label($media) : null)
                    ->noSearchResultsMessage(__('media.library_picker.no_library_image_matches')),
            ])
            ->action(function (array $data, FileUpload $component, Set $set) use ($fill): void {
                $media = app(MediaLibraryService::class)->findByPath((string) ($data['path'] ?? ''));

                if ($media === null || ! $media->isImage()) {
                    return;
                }

                // A FileUpload's state is a list of files keyed by a random id.
                $component->state([(string) Str::uuid() => $media->path]);
                $component->callAfterStateUpdated();

                foreach ($fill as $attribute => $target) {
                    if (filled($media->{$attribute})) {
                        $set($target, $media->{$attribute});
                    }
                }
            });
    }

    /**
     * @param  Collection<int, Media>  $images
     * @return array<string, string> path => thumbnail and title (HTML)
     */
    protected static function options(Collection $images): array
    {
        return $images->mapWithKeys(fn (Media $media): array => [$media->path => self::label($media)])->all();
    }

    protected static function label(Media $media): string
    {
        return '<span style="display: flex; align-items: center; gap: 0.75rem;">'
            .'<img src="'.e((string) $media->url()).'" alt="" loading="lazy" style="width: 4rem; height: 2.75rem; object-fit: cover; border-radius: 0.375rem; flex-shrink: 0;">'
            .'<span><span style="display: block; font-weight: 500;">'.e((string) ($media->title ?: $media->fileName())).'</span>'
            .'<span style="display: block; font-size: 0.75rem; opacity: 0.7;">'.e($media->summary()).'</span></span>'
            .'</span>';
    }
}
