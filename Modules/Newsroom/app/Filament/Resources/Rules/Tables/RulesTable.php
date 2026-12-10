<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Resources\Rules\Tables;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Modules\Core\Filament\Tables\TableActions;
use Modules\Newsroom\Models\Rule;
use Modules\Newsroom\Models\RuleRun;
use Modules\Newsroom\Services\RuleService;
use Modules\Seo\Filament\ActionErrors;

class RulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('newsroom.rules_table.rule'))
                    ->description(fn (Rule $r): string => self::sentence($r))
                    ->wrap()
                    ->searchable(),
                IconColumn::make('is_active')->label(__('newsroom.rules_table.active'))->boolean(),
                TextColumn::make('fired_count')->label(__('newsroom.rules_table.fired'))->numeric()->sortable(),
                TextColumn::make('last_fired_at')
                    ->label(__('newsroom.rules_table.last_fired'))
                    ->since()
                    ->placeholder(__('newsroom.rules_table.never'))
                    ->sortable(),
            ])
            ->defaultSort('id')
            ->emptyStateHeading(__('newsroom.rules_table.empty'))
            ->emptyStateDescription(__('newsroom.rules_table.empty_help'))
            ->recordActions([
                Action::make('log')
                    ->label(__('newsroom.rules_table.log'))
                    ->icon(Heroicon::OutlinedListBullet)
                    ->color('gray')
                    ->modalHeading(fn (Rule $r): string => $r->name)
                    ->modalContent(fn (Rule $r): HtmlString => self::log($r))
                    ->modalSubmitAction(false),
                TableActions::menu([
                    Action::make('toggle')
                        ->label(fn (Rule $r): string => __($r->is_active ? 'newsroom.rules_table.turn_off' : 'newsroom.rules_table.turn_on'))
                        ->icon(fn (Rule $r) => $r->is_active ? Heroicon::OutlinedPause : Heroicon::OutlinedPlay)
                        ->action(fn (Rule $r) => app(RuleService::class)->setActive($r, ! $r->is_active)),
                    EditAction::make()
                        ->using(fn (Rule $record, array $data, EditAction $action) => ActionErrors::run($action, fn () => app(RuleService::class)->update($record, $data))),
                    DeleteAction::make()
                        ->using(fn (Rule $record) => app(RuleService::class)->delete($record)),
                ]),
            ]);
    }

    /** "When … then …" in the admin's language. */
    protected static function sentence(Rule $rule): string
    {
        return __('newsroom.rules_table.sentence', [
            'when' => $rule->trigger->getLabel().($rule->trigger->range() !== null ? ' ('.number_format($rule->threshold).')' : '').($rule->category?->name ? ': '.$rule->category->name : ''),
            'then' => $rule->action->getLabel(),
            'hours' => $rule->cooldown_hours,
        ]);
    }

    protected static function log(Rule $rule): HtmlString
    {
        $runs = app(RuleService::class)->log($rule);

        if ($runs->isEmpty()) {
            return new HtmlString('<p style="opacity:.7">'.e(__('newsroom.rules_table.no_log')).'</p>');
        }

        return new HtmlString('<ul style="font-size:.85rem">'.$runs->map(static fn (RuleRun $run): string => '<li style="padding:.45rem 0;border-top:1px solid rgba(127,127,127,.15)">'
            .'<span style="opacity:.6">'.e($run->created_at->diffForHumans()).'</span> · <strong>'.e((string) $run->target_name).'</strong>'
            .'<div dir="ltr" style="text-align:start;color:'.($run->ok ? 'inherit' : '#dc2626').'">'.e($run->result).'</div></li>')->implode('').'</ul>');
    }
}
