<x-filament-widgets::widget>
    <x-filament::section :heading="$heading" :description="$description" compact>
        @if (empty($rows))
            <p style="opacity:.6;font-size:.875rem;padding:1rem 0;text-align:center">{{ __('analytics.common.no_data') }}</p>
        @else
            <table style="width:100%;font-size:.875rem;border-collapse:collapse">
                <thead>
                    <tr style="opacity:.6;font-size:.75rem;text-transform:uppercase;letter-spacing:.03em">
                        <th style="text-align:start;padding:.25rem 0;font-weight:500">{{ __('analytics.widgets.col_name') }}</th>
                        <th style="text-align:end;padding:.25rem .5rem;font-weight:500">{{ $metricLabel }}</th>
                        <th style="text-align:end;padding:.25rem .5rem;font-weight:500">{{ __('analytics.widgets.col_visitors') }}</th>
                        <th style="text-align:end;padding:.25rem 0;font-weight:500">{{ __('analytics.widgets.col_engaged') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td style="padding:.3rem 0;position:relative;max-width:0;width:60%">
                                <div style="position:absolute;inset:.15rem auto .15rem 0;width:{{ $row['share'] }}%;background:rgba(99,102,241,.14);border-radius:.25rem"></div>
                                <div style="position:relative;padding:0 .4rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $row['sub'] ?? $row['label'] }}">
                                    <span @if ($isPath && ! $row['sub']) style="font-family:ui-monospace,monospace;font-size:.8rem" @endif>{{ $row['label'] }}</span>
                                    @if ($row['sub'])
                                        <span style="opacity:.55;font-family:ui-monospace,monospace;font-size:.75rem;margin-left:.35rem">{{ $row['sub'] }}</span>
                                    @endif
                                </div>
                            </td>
                            <td style="text-align:end;padding:.3rem .5rem;font-variant-numeric:tabular-nums;font-weight:600">{{ $row['value'] }} <span style="opacity:.5;font-weight:400;font-size:.75rem">{{ $row['share'] }}%</span></td>
                            <td style="text-align:end;padding:.3rem .5rem;font-variant-numeric:tabular-nums">{{ $row['visitors'] }}</td>
                            <td style="text-align:end;padding:.3rem 0;font-variant-numeric:tabular-nums;opacity:.8">{{ $row['engaged'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if ($dimension === 'country' || $dimension === 'city')
            <p style="opacity:.5;font-size:.7rem;margin-top:.5rem">
                <a href="https://db-ip.com" target="_blank" rel="noopener">IP Geolocation by DB-IP</a>
            </p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
