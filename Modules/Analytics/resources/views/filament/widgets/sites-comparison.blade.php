<x-filament-widgets::widget>
    <x-filament::section :heading="__('analytics.widgets.side_by_side')" :description="__('analytics.widgets.side_by_side_help')" compact>
        <div style="overflow-x:auto">
            <table style="width:100%;font-size:.85rem;border-collapse:collapse;min-width:56rem">
                <thead>
                    <tr style="opacity:.6;font-size:.7rem;text-transform:uppercase;letter-spacing:.03em">
                        <th style="text-align:start;padding:.4rem 0;font-weight:500">{{ __('analytics.widgets.col_site') }}</th>
                        <th style="text-align:start;padding:.4rem .5rem;font-weight:500;width:22%">{{ __('analytics.widgets.col_page_views') }}</th>
                        <th style="text-align:end;padding:.4rem .5rem;font-weight:500">{{ __('analytics.widgets.col_visitors') }}</th>
                        <th style="text-align:end;padding:.4rem .5rem;font-weight:500">{{ __('analytics.widgets.col_sessions') }}</th>
                        <th style="text-align:end;padding:.4rem .5rem;font-weight:500">{{ __('analytics.widgets.col_new') }}</th>
                        <th style="text-align:end;padding:.4rem .5rem;font-weight:500">{{ __('analytics.widgets.col_pages_session') }}</th>
                        <th style="text-align:end;padding:.4rem .5rem;font-weight:500">{{ __('analytics.widgets.col_engaged') }}</th>
                        <th style="text-align:end;padding:.4rem .5rem;font-weight:500">{{ __('analytics.widgets.col_bounce') }}</th>
                        <th style="text-align:end;padding:.4rem 0;font-weight:500">{{ __('analytics.widgets.col_published') }}</th>
                    </tr>
                </thead>
                <tbody>
                        @php
                            $change = function (?float $value, bool $lowerIsBetter = false) use ($compare): string {
                                if (! $compare) {
                                    return '';
                                }

                                if ($value === null) {
                                    return '<span style="display:block;font-size:.7rem;opacity:.45">—</span>';
                                }

                                $good = $lowerIsBetter ? $value <= 0 : $value >= 0;

                                return '<span style="display:block;font-size:.7rem;color:'.($good ? '#16a34a' : '#dc2626').'">'.e(\Modules\Analytics\Support\Format::cell($value, 'change')).'</span>';
                            };
                        @endphp
                    @forelse ($rows as $row)
                        <tr style="border-top:1px solid rgba(127,127,127,.15)">
                            <td style="padding:.55rem 0">
                                <a href="{{ $row['switchUrl'] }}" style="font-weight:600">{{ $row['name'] }}</a>
                                <x-filament::badge :color="$row['statusColor']" size="sm" style="display:inline-flex;margin-left:.35rem">{{ $row['status'] }}</x-filament::badge>
                                @if ($row['url'])
                                    <a href="{{ $row['url'] }}" target="_blank" rel="noopener" style="display:block;opacity:.55;font-size:.75rem">{{ parse_url($row['url'], PHP_URL_HOST) }} ↗</a>
                                @endif
                            </td>
                            <td style="padding:.55rem .5rem">
                                <div style="display:flex;align-items:center;gap:.5rem">
                                    <div style="flex:1;height:.45rem;border-radius:9999px;background:rgba(127,127,127,.15)">
                                        <div style="height:100%;width:{{ $row['share'] }}%;border-radius:9999px;background:#6366f1"></div>
                                    </div>
                                    <span style="font-weight:600;font-variant-numeric:tabular-nums;min-width:3.5rem;text-align:end">
                                        {{ \Modules\Analytics\Support\Format::count($row['page_views']) }}
                                        {!! $change($row['page_views_change']) !!}
                                    </span>
                                </div>
                            </td>
                            <td style="text-align:end;padding:.55rem .5rem;font-variant-numeric:tabular-nums">{{ \Modules\Analytics\Support\Format::count($row['visitors']) }}{!! $change($row['visitors_change']) !!}</td>
                            <td style="text-align:end;padding:.55rem .5rem;font-variant-numeric:tabular-nums">{{ \Modules\Analytics\Support\Format::count($row['visits']) }}{!! $change($row['visits_change']) !!}</td>
                            <td style="text-align:end;padding:.55rem .5rem;font-variant-numeric:tabular-nums">{{ $row['new_visitors_share'] }}%</td>
                            <td style="text-align:end;padding:.55rem .5rem;font-variant-numeric:tabular-nums">{{ \Modules\Analytics\Support\Format::number((float) $row['pages_per_visit'], 2) }}</td>
                            <td style="text-align:end;padding:.55rem .5rem;font-variant-numeric:tabular-nums">{{ \Modules\Analytics\Support\Format::duration((int) $row['avg_engaged_seconds']) }}{!! $change($row['engaged_change']) !!}</td>
                            <td style="text-align:end;padding:.55rem .5rem;font-variant-numeric:tabular-nums">{{ $row['bounce_rate'] }}%{!! $change($row['bounce_change'], true) !!}</td>
                            <td style="text-align:end;padding:.55rem 0;font-variant-numeric:tabular-nums">{{ $row['articles_published'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" style="padding:1rem 0;text-align:center;opacity:.6">{{ __('analytics.widgets.no_sites') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
