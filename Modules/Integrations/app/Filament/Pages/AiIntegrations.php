<?php

declare(strict_types=1);

namespace Modules\Integrations\Filament\Pages;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;
use Modules\Integrations\Enums\IntegrationGroup;
use Modules\Integrations\Integrations\Ai\AiProviderIntegration;
use Modules\Newsroom\Services\AiService;

/**
 * AI providers: the chain and one tab per provider. Each tab shows today's use and what is left:
 * MediaVerse's own count against the free allowance, and the provider's own figures when it
 * reports them (Groq: requests left today; OpenAI / Claude: per minute; OpenRouter: the account).
 */
class AiIntegrations extends IntegrationsPage
{
    protected static ?int $navigationSort = 2;

    public static function group(): IntegrationGroup
    {
        return IntegrationGroup::Ai;
    }

    protected function afterFields(string $key): array
    {
        $integration = $this->integrations()[$key];

        if ($key === 'ai_chain') {
            return [
                Section::make(__('integrations.ai_integrations.today'))
                    ->description(__('integrations.ai_integrations.each_model_chain_order_ready_how'))
                    ->schema([
                        TextEntry::make('ai_usage')->hiddenLabel()->html()
                            ->state(fn (): HtmlString => $this->chainTable()),
                    ]),
            ];
        }

        if (! $integration instanceof AiProviderIntegration) {
            return [];
        }

        return [
            Section::make(__('integrations.ai_integrations.usage_today'))
                ->description($integration->usageNote())
                ->schema([
                    TextEntry::make("{$key}__usage")->hiddenLabel()->html()
                        ->state(fn (): HtmlString => $this->providerUsage($integration)),
                ]),
        ];
    }

    protected function chainTable(): HtmlString
    {
        $rows = '';

        foreach (app(AiService::class)->status() as $i => $row) {
            $state = match (true) {
                ! $row['configured'] => '<span style="color:#9ca3af">'.e(__('integrations.ai_usage.no_key')).'</span>',
                $row['resting_until'] !== null => '<span style="color:#d97706">'.e(__('integrations.ai_usage.resting_until', ['time' => $row['resting_until']->format('H:i')])).'</span>',
                $row['requests_left'] === 0 || $row['tokens_left'] === 0 => '<span style="color:#dc2626">'.e(__('integrations.ai_usage.used_up')).'</span>',
                default => '<span style="color:#16a34a">'.e(__('integrations.ai_usage.ready')).'</span>',
            };

            $rows .= '<tr style="border-top:1px solid rgba(127,127,127,.2)">'
                .$this->cell(($i + 1).'. '.e($row['label']).($row['free'] ? '' : ' <small>('.e(__('integrations.ai_usage.paid')).')</small>'))
                .$this->cell('<code>'.e($row['model'] ?? '—').'</code>')
                .$this->cell($state)
                .$this->cell($this->meter($row['requests'], $row['daily_requests'], 'requests'))
                .$this->cell($this->meter($row['tokens'], $row['daily_tokens'], 'tokens'))
                .'</tr>'
                .($row['last_error'] ? '<tr><td></td><td colspan="4" style="padding:0 8px 6px;font-size:12px;color:#9ca3af">'.e(__('integrations.ai_usage.last_error', ['error' => $row['last_error']])).'</td></tr>' : '');
        }

        return $this->table([__('integrations.ai_usage.provider'), __('integrations.ai_usage.model'), __('integrations.ai_usage.now'), __('integrations.ai_usage.requests_today'), __('integrations.ai_usage.tokens_today')], $rows);
    }

    protected function providerUsage(AiProviderIntegration $integration): HtmlString
    {
        $rows = '';
        $windows = $integration->reportedLimits();

        foreach (app(AiService::class)->status($integration->provider()) as $row) {
            $rows .= '<tr style="border-top:1px solid rgba(127,127,127,.2)">'
                .$this->cell('<code>'.e($row['model'] ?? '—').'</code>')
                .$this->cell($this->meter($row['requests'], $row['daily_requests'], 'requests'))
                .$this->cell($this->meter($row['tokens'], $row['daily_tokens'], 'tokens'))
                .($windows === [] ? '' : $this->cell($this->reported($row['provider_limits'], $row['limits_checked_at'], $windows)))
                .'</tr>';
        }

        $headers = [__('integrations.ai_usage.model'), __('integrations.ai_usage.requests_counted'), __('integrations.ai_usage.tokens_counted')];

        if ($windows !== []) {
            $headers[] = __('integrations.ai_usage.provider_says');
        }

        $html = $this->table($headers, $rows)->toHtml();

        if ($integration->provider() === 'openrouter') {
            $html .= $this->openRouterAccount();
        }

        return new HtmlString($html);
    }

    /**
     * "12 used · 988 left of 1,000" with a thin bar, or just "12 used" when the allowance is not counted.
     */
    protected function meter(int $used, int $allowance, string $unit): string
    {
        if ($allowance <= 0) {
            return e(__('integrations.ai_usage.used', ['count' => number_format($used)])).' <small style="color:#9ca3af">('.e(__('integrations.ai_usage.no_limit')).')</small>';
        }

        $left = max(0, $allowance - $used);
        $percent = min(100, (int) round($used / $allowance * 100));
        $color = $percent >= 90 ? '#dc2626' : ($percent >= 70 ? '#d97706' : '#16a34a');

        return __('integrations.ai_usage.meter', ['used' => number_format($used), 'left' => '<strong>'.number_format($left).'</strong>', 'total' => number_format($allowance)])
            .'<div style="height:4px;margin-top:4px;border-radius:2px;background:rgba(127,127,127,.2)">'
            .'<div style="height:4px;width:'.$percent.'%;border-radius:2px;background:'.$color.'"></div></div>';
    }

    /**
     * What the provider said with its last answer.
     *
     * @param  array<string, int|string>  $limits
     * @param  array{requests?: string, tokens?: string}  $windows
     */
    protected function reported(array $limits, ?\Carbon\CarbonInterface $at, array $windows): string
    {
        if ($limits === []) {
            return '<span style="color:#9ca3af">'.e(__('integrations.ai_usage.nothing_yet')).'</span>';
        }

        $lines = [];

        foreach ($windows as $kind => $window) {
            if (isset($limits["{$kind}_remaining"], $limits["{$kind}_limit"])) {
                $lines[] = __('integrations.ai_usage.left_'.$kind.'_'.$window, ['left' => '<strong>'.number_format((int) $limits["{$kind}_remaining"]).'</strong>', 'total' => number_format((int) $limits["{$kind}_limit"])]);
            }
        }

        return implode('<br>', $lines).($at ? '<br><small style="color:#9ca3af">'.e(__('integrations.ai_usage.as_of', ['time' => $at->diffForHumans()])).'</small>' : '');
    }

    protected function openRouterAccount(): string
    {
        $account = Cache::remember('integrations.openrouter_account', 600, fn (): ?array => app(AiService::class)->openRouterAccount());

        if ($account === null) {
            return '<p style="margin-top:12px;color:#9ca3af">'.e(__('integrations.ai_usage.openrouter_none')).'</p>';
        }

        $tier = $account['is_free_tier']
            ? __('integrations.ai_usage.openrouter_free')
            : __('integrations.ai_usage.openrouter_paid');
        $credits = e(__('integrations.ai_usage.credits_used', ['amount' => '$'.number_format($account['usage'], 2)]))
            .($account['usage_daily'] !== null ? ' '.e(__('integrations.ai_usage.credits_today', ['amount' => '$'.number_format($account['usage_daily'], 2)])) : '')
            .($account['limit_remaining'] !== null ? ' · '.e(__('integrations.ai_usage.credits_left', ['amount' => '$'.number_format($account['limit_remaining'], 2)])) : '');

        return '<p style="margin-top:12px">'.$tier.'<br>'.$credits.'<br><small style="color:#9ca3af">'.e(__('integrations.ai_usage.openrouter_refreshed')).'</small></p>';
    }

    protected function cell(string $html): string
    {
        return '<td style="padding:6px 8px;vertical-align:top">'.$html.'</td>';
    }

    /** @param  list<string>  $headers */
    protected function table(array $headers, string $rows): HtmlString
    {
        $head = implode('', array_map(static fn (string $h): string => '<th style="padding:6px 8px">'.e($h).'</th>', $headers));

        return new HtmlString('<table style="width:100%;font-size:14px"><thead><tr style="text-align:start">'.$head.'</tr></thead><tbody>'.$rows.'</tbody></table>');
    }
}
