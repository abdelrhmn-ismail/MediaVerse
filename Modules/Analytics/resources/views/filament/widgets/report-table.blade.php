<x-filament-widgets::widget>
    <x-filament::section :heading="$title" :description="$description" compact>
        <x-slot name="afterHeader">
            <x-filament::icon-button
                icon="heroicon-o-arrow-down-tray"
                color="gray"
                size="sm"
                wire:click="download"
                :label="__('analytics.common.download_csv')"
                :tooltip="__('analytics.common.download_csv')"
            />
        </x-slot>

        @if (! empty($controlsView))
            @include($controlsView)
        @endif

        @if (empty($rows))
            <p style="opacity:.6;font-size:.875rem;padding:1rem 0;text-align:center">{{ __('analytics.common.no_data') }}</p>
        @else
            <div style="overflow-x:auto">
                <table style="width:100%;font-size:.85rem;border-collapse:collapse">
                    <thead>
                        <tr style="opacity:.6;font-size:.7rem;text-transform:uppercase;letter-spacing:.03em">
                            @foreach ($columns as $key => $column)
                                <th style="padding:.3rem .4rem;font-weight:500;white-space:nowrap;text-align:{{ $loop->first || in_array($column['type'], ['text', 'path', 'country'], true) ? 'start' : 'end' }}" @if (! empty($column['help'])) title="{{ $column['help'] }}" @endif>{{ $column['label'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr style="border-top:1px solid rgba(127,127,127,.12)">
                                @foreach ($columns as $key => $column)
                                    @php($value = $row[$key] ?? null)
                                    @if ($loop->first)
                                        <td style="padding:.35rem .4rem;position:relative;max-width:22rem;min-width:9rem">
                                            @if ($barColumn !== false)
                                                <div style="position:absolute;inset:.2rem auto .2rem 0;width:{{ round(((int) ($row[$barColumn] ?? 0)) / $max * 100, 1) }}%;background:rgba(99,102,241,.13);border-radius:.25rem"></div>
                                            @endif
                                            <div style="position:relative;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $value }}">
                                                @if ($column['type'] === 'country' && ! empty($row['_code']))
                                                    <span>{{ \Modules\Analytics\Support\Countries::flag($row['_code']) }}</span>
                                                @endif
                                                <span @if ($column['type'] === 'path') style="font-family:ui-monospace,monospace;font-size:.78rem" @endif>{{ \Modules\Analytics\Support\Format::cell($value, $column['type']) }}</span>
                                                @if (! empty($column['sub']) && ! empty($row[$column['sub']]) && $row[$column['sub']] !== $value)
                                                    <span style="display:block;opacity:.55;font-family:ui-monospace,monospace;font-size:.72rem;overflow:hidden;text-overflow:ellipsis">{{ $row[$column['sub']] }}</span>
                                                @endif
                                            </div>
                                        </td>
                                    @elseif ($column['type'] === 'change')
                                        <td style="padding:.35rem .4rem;text-align:end;white-space:nowrap;font-variant-numeric:tabular-nums;color:{{ $value === null ? 'inherit' : ((float) $value >= 0 ? '#16a34a' : '#dc2626') }};{{ $value === null ? 'opacity:.45' : '' }}">{{ \Modules\Analytics\Support\Format::cell($value, 'change') }}</td>
                                    @elseif (in_array($column['type'], ['text', 'path', 'country'], true))
                                        <td style="padding:.35rem .4rem;max-width:16rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;{{ $column['type'] === 'path' ? 'font-family:ui-monospace,monospace;font-size:.78rem' : '' }}" title="{{ $value }}">{{ \Modules\Analytics\Support\Format::cell($value, $column['type']) }}</td>
                                    @else
                                        <td style="padding:.35rem .4rem;text-align:end;white-space:nowrap;font-variant-numeric:tabular-nums;{{ ! empty($column['bar']) ? 'font-weight:600' : '' }}">{{ \Modules\Analytics\Support\Format::cell($value, $column['type']) }}</td>
                                    @endif
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if (in_array($report, ['countries', 'cities', 'article_countries'], true))
            <p style="opacity:.5;font-size:.7rem;margin-top:.5rem">
                <a href="https://db-ip.com" target="_blank" rel="noopener">IP Geolocation by DB-IP</a>
            </p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
