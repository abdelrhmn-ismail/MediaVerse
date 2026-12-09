<x-filament-panels::page>
    {{-- Platform --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(15rem,1fr));gap:1rem">
        <x-filament::section compact :heading="__('sites.platform_health.queue')">
            <p style="font-size:1.75rem;font-weight:700;font-variant-numeric:tabular-nums">{{ number_format($platform['pending_jobs']) }}</p>
            <p style="opacity:.65;font-size:.85rem">{{ __('sites.platform_health.pending_jobs') }}</p>
            <p style="margin-top:.5rem;font-size:.9rem;color:{{ ($platform['failed_jobs'] === 0) ? '#10b981' : '#ef4444' }}">{{ __('sites.platform_health.failed_jobs', ['count' => number_format($platform['failed_jobs'])]) }}</p>
        </x-filament::section>

        <x-filament::section compact :heading="__('sites.platform_health.scheduler')">
            <p style="font-size:1rem;font-weight:600;color:{{ ($platform['scheduler_ok']) ? '#10b981' : '#ef4444' }}">
                {{ $platform['scheduler_ok'] ? __('sites.platform_health.running') : __('sites.platform_health.not_running') }}
            </p>
            <p style="opacity:.65;font-size:.85rem">
                {{ __('sites.platform_health.last_run', ['time' => $platform['scheduler_last_run']?->diffForHumans() ?? __('sites.platform_health.never')]) }}
            </p>
            @unless ($platform['scheduler_ok'])
                <p style="font-size:.8rem;margin-top:.4rem;opacity:.8">{{ __('sites.platform_health.no_heartbeat', ['minutes' => $heartbeatMax]) }} <code>php artisan schedule:work</code></p>
            @endunless
        </x-filament::section>

        <x-filament::section compact :heading="__('sites.platform_health.geoip')">
            @if ($platform['geoip_exists'])
                <p style="font-size:1rem;font-weight:600;color:{{ ($platform['geoip_ok']) ? '#10b981' : '#ef4444' }}">{{ $platform['geoip_ok'] ? __('sites.platform_health.up_to_date') : __('sites.platform_health.outdated') }}</p>
                <p style="opacity:.65;font-size:.85rem">{{ $platform['geoip_date']->translatedFormat('j M Y') }} · {{ $platform['geoip_size_mb'] }} MB</p>
                @unless ($platform['geoip_ok'])
                    <p style="font-size:.8rem;margin-top:.4rem;opacity:.8">{{ __('sites.platform_health.older_than', ['days' => $geoipMaxAge]) }} <code>php artisan analytics:update-geoip</code></p>
                @endunless
            @else
                <p style="font-size:1rem;font-weight:600;color:#ef4444">{{ __('sites.platform_health.missing') }}</p>
                <p style="font-size:.8rem;opacity:.8">{{ __('sites.platform_health.run') }} <code>php artisan analytics:update-geoip</code></p>
            @endif
        </x-filament::section>

        <x-filament::section compact :heading="__('sites.platform_health.disk')">
            <p style="font-size:1.75rem;font-weight:700;font-variant-numeric:tabular-nums">{{ $platform['disk_free_gb'] ?? '?' }} GB</p>
            <p style="opacity:.65;font-size:.85rem">{{ __('sites.platform_health.free_of', ['total' => $platform['disk_total_gb'] ?? '?']) }}</p>
        </x-filament::section>
    </div>

    @if ($r2)
        {{-- Cloudflare R2: a tiny file is written, read and deleted under platform/health-check/ on each visit. --}}
        <x-filament::section compact :heading="__('sites.platform_health.r2')" :description="$r2['active'] ? __('sites.platform_health.in_use') : __('sites.platform_health.not_in_use')">
            <p style="font-size:1rem;font-weight:600;color:{{ $r2['ok'] ? '#10b981' : '#ef4444' }}">{{ $r2['ok'] ? __('sites.platform_health.working') : __('sites.platform_health.not_working') }}</p>
            <p style="font-size:.875rem;margin-top:.25rem">{{ $r2['message'] }}</p>
            <div style="display:flex;gap:1rem;margin-top:.5rem;font-size:.85rem">
                @foreach ($r2['steps'] as $step => $passed)
                    <span style="color:{{ $passed ? '#10b981' : '#9ca3af' }}">{{ $passed ? '✓' : '✗' }} {{ __('sites.platform_health.steps.'.$step) }}</span>
                @endforeach
            </div>
            <p style="opacity:.65;font-size:.8rem;margin-top:.5rem">
                {{ __('sites.platform_health.bucket') }}: <code>{{ $r2['bucket'] ?: '—' }}</code> · {{ __('sites.platform_health.public_url') }}: <code>{{ $r2['public_url'] ?: '—' }}</code>
            </p>
            @if ($r2['warning'])
                <p style="font-size:.8rem;margin-top:.4rem;color:#f59e0b">{{ $r2['warning'] }}</p>
            @endif
        </x-filament::section>
    @endif

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(18rem,1fr));gap:1rem">
        <x-filament::section compact :heading="__('sites.platform_health.versions')">
            @foreach ($platform['versions'] as $name => $version)
                <div style="display:flex;justify-content:space-between;font-size:.875rem;padding:.25rem 0;border-bottom:1px solid rgba(127,127,127,.12)">
                    <span style="opacity:.7">{{ $name }}</span><span style="font-family:ui-monospace,monospace">{{ $version }}</span>
                </div>
            @endforeach
        </x-filament::section>

        <x-filament::section compact :heading="__('sites.platform_health.drivers')">
            @foreach ($platform['drivers'] as $name => $driver)
                <div style="display:flex;justify-content:space-between;font-size:.875rem;padding:.25rem 0;border-bottom:1px solid rgba(127,127,127,.12)">
                    <span style="opacity:.7">{{ $name }}</span><span style="font-family:ui-monospace,monospace">{{ $driver }}</span>
                </div>
            @endforeach
        </x-filament::section>
    </div>

    {{-- Sites --}}
    <x-filament::section :heading="__('sites.platform_health.sites')" :description="__('sites.platform_health.sites_help')" compact>
        <div style="overflow-x:auto">
            <table style="width:100%;font-size:.85rem;border-collapse:collapse;min-width:56rem">
                <thead>
                    <tr style="opacity:.6;font-size:.7rem;text-transform:uppercase;letter-spacing:.03em;text-align:end">
                        <th style="text-align:start;padding:.4rem 0;font-weight:500">{{ __('sites.platform_health.site') }}</th>
                        <th style="text-align:start;padding:.4rem .5rem;font-weight:500">{{ __('sites.platform_health.database') }}</th>
                        <th style="padding:.4rem .5rem;font-weight:500">{{ __('sites.platform_health.db_size') }}</th>
                        <th style="padding:.4rem .5rem;font-weight:500">{{ __('sites.platform_health.files') }}</th>
                        @foreach ($tables as $table)
                            <th style="padding:.4rem .5rem;font-weight:500">{{ str_replace(['analytics_', '_'], ['', ' '], $table) }}</th>
                        @endforeach
                        <th style="text-align:start;padding:.4rem .5rem;font-weight:500">{{ __('sites.platform_health.last_published') }}</th>
                        <th style="text-align:start;padding:.4rem 0;font-weight:500">{{ __('sites.platform_health.latest_migration') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sites as $site)
                        <tr style="border-top:1px solid rgba(127,127,127,.15);font-variant-numeric:tabular-nums;text-align:end">
                            <td style="text-align:start;padding:.5rem 0">
                                <span style="font-weight:600">{{ $site['name'] }}</span>
                                <x-filament::badge :color="$site['status']->getColor()" size="sm" style="display:inline-flex;margin-inline-start:.3rem">{{ $site['status']->getLabel() }}</x-filament::badge>
                            </td>
                            <td style="text-align:start;padding:.5rem;font-family:ui-monospace,monospace;font-size:.75rem">{{ $site['database'] }}</td>
                            <td style="padding:.5rem">{{ $site['size_mb'] }} MB</td>
                            <td style="padding:.5rem">{{ $site['storage_mb'] }} MB</td>
                            @if ($site['error'])
                                <td colspan="{{ count($tables) + 2 }}" style="text-align:start;padding:.5rem;color:#ef4444">{{ __('sites.platform_health.db_error') }}: {{ \Illuminate\Support\Str::limit($site['error'], 120) }}</td>
                            @else
                                @foreach ($tables as $table)
                                    <td style="padding:.5rem">{{ isset($site['counts'][$table]) ? number_format($site['counts'][$table]) : '—' }}</td>
                                @endforeach
                                <td style="text-align:start;padding:.5rem">{{ $site['last_published_at'] ? \Illuminate\Support\Carbon::parse($site['last_published_at'])->diffForHumans() : '—' }}</td>
                                <td style="text-align:start;padding:.5rem 0;font-family:ui-monospace,monospace;font-size:.7rem;opacity:.75">{{ $site['latest_migration'] ?? '—' }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($tables) + 6 }}" style="padding:1rem 0;text-align:center;opacity:.6">{{ __('sites.platform_health.no_sites') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
