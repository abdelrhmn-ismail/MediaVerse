<?php

declare(strict_types=1);

namespace Modules\Integrations\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Modules\Integrations\Enums\IntegrationGroup;
use Modules\Integrations\Enums\IntegrationStatus;
use Modules\Integrations\Services\IntegrationService;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * Every outside service at a glance: Connected / Not tested / Failing / Not set / Off, grouped
 * like the menu, with a link to each page. Super admins only.
 */
class IntegrationsOverview extends Page
{
    use TranslatedPage;

    protected static string $lang = 'integrations.integrations_overview';

    protected static ?string $slug = 'integrations';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static string|UnitEnum|null $navigationGroup = 'Integrations';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public function getSubheading(): string
    {
        return __('integrations.integrations_overview.keys_passwords_outside_services_stored_encrypted');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test_all')
                ->label(__('integrations.integrations_overview.test_all'))
                ->icon(Heroicon::OutlinedBolt)
                ->action(function (IntegrationService $service): void {
                    $ok = 0;
                    $failed = [];

                    foreach ($service->overview() as $row) {
                        if (in_array($row['status'], [IntegrationStatus::Off, IntegrationStatus::NotSet], true)) {
                            continue;
                        }

                        if ($service->test($row['integration']->key())->ok) {
                            $ok++;
                        } else {
                            $failed[] = $row['integration']->label();
                        }
                    }

                    Notification::make()
                        ->status($failed === [] ? 'success' : 'danger')
                        ->title(__('integrations.common.working', ['count' => $ok]).($failed === [] ? '' : '، '.__('integrations.common.failing_count', ['count' => count($failed)])))
                        ->body($failed === [] ? null : __('integrations.common.failing_list', ['names' => implode(', ', $failed)]))
                        ->send();
                }),
        ];
    }

    public function content(Schema $schema): Schema
    {
        $sections = [];

        foreach (IntegrationGroup::cases() as $group) {
            $sections[] = Section::make($group->getLabel())
                ->icon($group->icon())
                ->description($group->description())
                ->schema([
                    TextEntry::make("group_{$group->value}")
                        ->label($group->getLabel())
                        ->hiddenLabel()
                        ->state(fn (): HtmlString => $this->table($group))
                        ->html(),
                ]);
        }

        return $schema->components($sections);
    }

    protected function table(IntegrationGroup $group): HtmlString
    {
        $rows = '';
        $url = $this->pageUrl($group);

        foreach (app(IntegrationService::class)->overview() as $row) {
            if ($row['integration']->group() !== $group) {
                continue;
            }

            $status = $row['status'];
            $rows .= '<tr style="border-top:1px solid rgba(127,127,127,.2)">'
                .'<td style="padding:6px 8px"><a href="'.e($url).'" style="text-decoration:underline">'.e($row['integration']->label()).'</a></td>'
                .'<td style="padding:6px 8px;color:'.$status->hex().';font-weight:600;white-space:nowrap">'.e($status->getLabel()).'</td>'
                .'<td style="padding:6px 8px;white-space:nowrap;color:#6b7280">'.($row['tested_at'] ? e($row['tested_at']->diffForHumans()) : '—').'</td>'
                .'<td style="padding:6px 8px;color:#6b7280">'.e((string) $row['message']).'</td>'
                .'</tr>';
        }

        return new HtmlString('<table style="width:100%;font-size:14px"><thead><tr style="text-align:start">'
            .'<th style="padding:6px 8px">'.e(__('integrations.overview_table.service')).'</th><th style="padding:6px 8px">'.e(__('fields.status')).'</th><th style="padding:6px 8px">'.e(__('integrations.overview_table.last_test')).'</th><th style="padding:6px 8px">'.e(__('integrations.overview_table.result')).'</th>'
            .'</tr></thead><tbody>'.$rows.'</tbody></table>');
    }

    protected function pageUrl(IntegrationGroup $group): string
    {
        $page = match ($group) {
            IntegrationGroup::Ai => AiIntegrations::class,
            IntegrationGroup::Storage => StorageIntegrations::class,
            IntegrationGroup::Email => EmailIntegrations::class,
            IntegrationGroup::ContentSources => ContentSourcesIntegrations::class,
            IntegrationGroup::MarketData => MarketDataIntegrations::class,
            IntegrationGroup::Seo => SeoIntegrations::class,
            IntegrationGroup::Channels => ChannelsIntegrations::class,
        };

        return $page::getUrl();
    }
}
