<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Resources\Rules\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Modules\Articles\Models\Category;
use Modules\Newsroom\Enums\RuleAction;
use Modules\Newsroom\Enums\RuleTrigger;

class RuleForm
{
    public static function configure(Schema $schema): Schema
    {
        $trigger = static fn (Get $get): ?RuleTrigger => $get('trigger') instanceof RuleTrigger ? $get('trigger') : RuleTrigger::tryFrom((string) $get('trigger'));

        return $schema->components([
            TextInput::make('name')
                ->label(__('newsroom.rule_form.name'))
                ->placeholder(__('newsroom.rule_form.name_example'))
                ->required()->maxLength(120)
                ->columnSpanFull(),
            Select::make('trigger')
                ->label(__('newsroom.rule_form.when'))
                ->options(RuleTrigger::class)
                ->required()
                ->live(),
            TextInput::make('threshold')
                ->label(fn (Get $get): string => __('newsroom.rule_form.threshold_'.($trigger($get)?->value ?? 'views_hour')))
                ->integer()
                ->minValue(fn (Get $get): int => $trigger($get)?->range()['min'] ?? 0)
                ->maxValue(fn (Get $get): int => $trigger($get)?->range()['max'] ?? 0)
                ->visible(fn (Get $get): bool => $trigger($get)?->range() !== null)
                ->required(fn (Get $get): bool => $trigger($get)?->range() !== null),
            Select::make('category_id')
                ->label(__('newsroom.rule_form.category'))
                ->options(fn (): array => Category::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                ->visible(fn (Get $get): bool => (bool) $trigger($get)?->needsCategory())
                ->required(fn (Get $get): bool => (bool) $trigger($get)?->needsCategory()),
            Select::make('action')
                ->label(__('newsroom.rule_form.then'))
                ->options(fn (Get $get): array => collect(RuleAction::cases())
                    ->filter(fn (RuleAction $a): bool => ($t = $trigger($get)) === null || $a->fits($t))
                    ->mapWithKeys(fn (RuleAction $a): array => [$a->value => $a->getLabel()])
                    ->all())
                ->formatStateUsing(fn ($state) => $state instanceof RuleAction ? $state->value : $state)
                ->required()
                ->live(),
            Textarea::make('message')
                ->label(__('newsroom.rule_form.message'))
                ->helperText(__('newsroom.rule_form.message_help'))
                ->rows(2)->maxLength(500)
                ->visible(fn (Get $get): bool => (string) ($get('action') instanceof RuleAction ? $get('action')->value : $get('action')) === RuleAction::Telegram->value)
                ->columnSpanFull(),
            TextInput::make('cooldown_hours')
                ->label(__('newsroom.rule_form.cooldown'))
                ->helperText(__('newsroom.rule_form.cooldown_help'))
                ->integer()->minValue(1)->maxValue(720)->default(24)->required(),
            Toggle::make('is_active')
                ->label(__('newsroom.rule_form.active'))
                ->default(true),
        ]);
    }
}
