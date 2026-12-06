<x-filament-widgets::widget>
    <x-filament::section heading="Sites compared" description="Pick a site in the top bar to see its full analytics." compact>
        <div style="overflow-x:auto">
            <table style="width:100%;font-size:.875rem;border-collapse:collapse;min-width:44rem">
                <thead>
                    <tr style="opacity:.6;font-size:.75rem;text-transform:uppercase;letter-spacing:.03em">
                        <th style="text-align:left;padding:.4rem 0;font-weight:500">Site</th>
                        <th style="text-align:left;padding:.4rem .5rem;font-weight:500;width:28%">Page views</th>
                        <th style="text-align:right;padding:.4rem .5rem;font-weight:500">Change</th>
                        <th style="text-align:right;padding:.4rem .5rem;font-weight:500">Visitors</th>
                        <th style="text-align:right;padding:.4rem .5rem;font-weight:500">Bounce</th>
                        <th style="text-align:right;padding:.4rem .5rem;font-weight:500">Engaged</th>
                        <th style="text-align:right;padding:.4rem 0;font-weight:500">Published</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr style="border-top:1px solid rgba(127,127,127,.15)">
                            <td style="padding:.55rem 0">
                                <a href="{{ $row['switchUrl'] }}" style="font-weight:600">{{ $row['name'] }}</a>
                                <x-filament::badge :color="$row['statusColor']" size="sm" style="display:inline-flex;margin-left:.35rem">{{ $row['status'] }}</x-filament::badge>
                                <a href="{{ $row['url'] }}" target="_blank" rel="noopener" style="display:block;opacity:.55;font-size:.75rem">{{ parse_url($row['url'], PHP_URL_HOST) }} ↗</a>
                            </td>
                            <td style="padding:.55rem .5rem">
                                <div style="display:flex;align-items:center;gap:.5rem">
                                    <div style="flex:1;height:.45rem;border-radius:9999px;background:rgba(127,127,127,.15)">
                                        <div style="height:100%;width:{{ $row['share'] }}%;border-radius:9999px;background:#6366f1"></div>
                                    </div>
                                    <span style="font-weight:600;font-variant-numeric:tabular-nums;min-width:3.5rem;text-align:right">{{ $row['views'] }}</span>
                                </div>
                            </td>
                            <td style="text-align:right;padding:.55rem .5rem;font-variant-numeric:tabular-nums;color:{{ $row['change'] === null ? 'inherit' : ($row['change'] >= 0 ? '#10b981' : '#ef4444') }}">
                                {{ $row['change'] === null ? '—' : ($row['change'] >= 0 ? '+' : '').$row['change'].'%' }}
                            </td>
                            <td style="text-align:right;padding:.55rem .5rem;font-variant-numeric:tabular-nums">{{ $row['visitors'] }}</td>
                            <td style="text-align:right;padding:.55rem .5rem;font-variant-numeric:tabular-nums">{{ $row['bounce'] }}</td>
                            <td style="text-align:right;padding:.55rem .5rem;font-variant-numeric:tabular-nums">{{ $row['engaged'] }}</td>
                            <td style="text-align:right;padding:.55rem 0;font-variant-numeric:tabular-nums">{{ $row['articles'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="padding:1rem 0;text-align:center;opacity:.6">No sites yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
