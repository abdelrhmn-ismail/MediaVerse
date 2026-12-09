<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Resources\Redirects\Schemas;

use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Modules\Seo\Enums\RedirectType;

class RedirectForm
{
    public static function configure(Schema $schema, bool $withFrom = true): Schema
    {
        return $schema->components(self::fields($withFrom));
    }

    /** @return array<\Filament\Schemas\Components\Component|\Filament\Forms\Components\Field> */
    public static function fields(bool $withFrom = true): array
    {
        return array_values(array_filter([
            $withFrom ? TextInput::make('from_path')
                ->label(__('seo.redirect_form.old_path'))
                ->placeholder(__('seo.redirect_form.old_article'))
                ->helperText(__('seo.redirect_form.path_site_should_not_show_not'))
                ->required()
                ->maxLength(255) : null,

            Radio::make('status_code')
                ->label(__('seo.redirect_form.type'))
                ->options(RedirectType::class)
                ->default(RedirectType::Permanent->value)
                ->required()
                ->live(),

            TextInput::make('to_path')
                ->label(__('seo.redirect_form.redirect'))
                ->placeholder(__('seo.redirect_form.new_article_https_other_site_com'))
                ->helperText(__('seo.redirect_form.path_site_full_url'))
                ->maxLength(255)
                ->required(fn (Get $get): bool => self::type($get('status_code'))?->hasTarget() ?? true)
                ->visible(fn (Get $get): bool => self::type($get('status_code'))?->hasTarget() ?? true),
        ]));
    }

    protected static function type(mixed $state): ?RedirectType
    {
        return $state instanceof RedirectType ? $state : RedirectType::tryFrom((int) $state);
    }
}
