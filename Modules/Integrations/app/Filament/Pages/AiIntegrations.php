<?php

declare(strict_types=1);

namespace Modules\Integrations\Filament\Pages;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Illuminate\Support\HtmlString;
use Modules\Integrations\Enums\IntegrationGroup;
use Modules\Newsroom\Services\AiService;

class AiIntegrations extends IntegrationsPage
{
    protected static ?int $navigationSort = 2;

    public static function group(): IntegrationGroup
    {
        return IntegrationGroup::Ai;
    }

    protected function afterFields(string $key): array
    {
        if ($key !== 'ai_chain') {
            return [];
        }

        return [
            Section::make('Today')
                ->description('Each model of the chain, in order: is it ready, and how much of the free allowance is used.')
                ->schema([
                    TextEntry::make('ai_usage')
                        ->hiddenLabel()
                        ->state(fn (): HtmlString => $this->providersTable())
                        ->html(),
                ]),
        ];
    }

    protected function providersTable(): HtmlString
    {
        $rows = '';

        foreach (app(AiService::class)->status() as $i => $row) {
            $limit = $row['daily_requests'] > 0 ? ' / '.number_format($row['daily_requests']) : '';
            $state = match (true) {
                ! $row['configured'] => '<span style="color:#9ca3af">No key or model</span>',
                $row['resting_until'] !== null => '<span style="color:#d97706">Resting until '.e($row['resting_until']->format('H:i')).'</span>',
                default => '<span style="color:#16a34a">Ready</span>',
            };

            $rows .= '<tr style="border-top:1px solid rgba(127,127,127,.2)">'
                .'<td style="padding:6px 8px">'.($i + 1).'. '.e($row['label']).($row['free'] ? '' : ' <small>(paid)</small>').'</td>'
                .'<td style="padding:6px 8px"><code>'.e($row['model'] ?? '—').'</code></td>'
                .'<td style="padding:6px 8px">'.$state.'</td>'
                .'<td style="padding:6px 8px;text-align:right">'.number_format($row['requests']).$limit.'</td>'
                .'<td style="padding:6px 8px;text-align:right">'.number_format($row['tokens']).'</td>'
                .'</tr>'
                .($row['last_error'] ? '<tr><td></td><td colspan="4" style="padding:0 8px 6px;font-size:12px;color:#9ca3af">Last error: '.e($row['last_error']).'</td></tr>' : '');
        }

        return new HtmlString('<table style="width:100%;font-size:14px"><thead><tr style="text-align:left">'
            .'<th style="padding:6px 8px">Provider</th><th style="padding:6px 8px">Model</th><th style="padding:6px 8px">Now</th>'
            .'<th style="padding:6px 8px;text-align:right">Requests today</th><th style="padding:6px 8px;text-align:right">Tokens today</th>'
            .'</tr></thead><tbody>'.$rows.'</tbody></table>');
    }
}
