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
                ->label('Old path')
                ->placeholder('/old-article')
                ->helperText('The path on this site that should not show a "not found" page. A full URL works too.')
                ->required()
                ->maxLength(255) : null,

            Radio::make('status_code')
                ->label('Type')
                ->options(RedirectType::class)
                ->default(RedirectType::Permanent->value)
                ->required()
                ->live(),

            TextInput::make('to_path')
                ->label('Redirect to')
                ->placeholder('/new-article or https://other-site.com/page')
                ->helperText('A path on this site or a full URL.')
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
