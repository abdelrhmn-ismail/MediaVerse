{{-- Platform admin "SEO overview". Data comes from Modules\Seo\Services\SeoOverviewService. --}}
<x-filament-panels::page>
    <x-filament::section :heading="__('seo.overview.sites')" :description="__('seo.overview.sites_help')" compact>
        <div style="overflow-x:auto">
            <table style="width:100%;font-size:.85rem;border-collapse:collapse;min-width:60rem">
                <thead>
                    <tr style="opacity:.6;font-size:.7rem;text-transform:uppercase;letter-spacing:.03em;text-align:end">
                        <th style="text-align:start;padding:.4rem 0;font-weight:500">{{ __('seo.overview.site') }}</th>
                        <th style="padding:.4rem .5rem;font-weight:500">{{ __('seo.overview.score') }}</th>
                        <th style="padding:.4rem .5rem;font-weight:500">{{ __('seo.overview.articles') }}</th>
                        <th style="padding:.4rem .5rem;font-weight:500">{{ __('seo.overview.missing_meta') }}</th>
                        <th style="padding:.4rem .5rem;font-weight:500">{{ __('seo.overview.missing_alt') }}</th>
                        <th style="padding:.4rem .5rem;font-weight:500">{{ __('seo.overview.not_found', ['days' => $notFoundDays]) }}</th>
                        <th style="padding:.4rem .5rem;font-weight:500">{{ __('seo.overview.redirects') }}</th>
                        <th style="text-align:start;padding:.4rem .5rem;font-weight:500">{{ __('seo.overview.indexing') }}</th>
                        <th style="text-align:start;padding:.4rem 0;font-weight:500">{{ __('seo.overview.last_ping') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sites as $site)
                        <tr style="border-top:1px solid rgba(127,127,127,.15);text-align:end;font-variant-numeric:tabular-nums">
                            <td style="text-align:start;padding:.5rem 0">
                                <span style="font-weight:600">{{ $site['name'] }}</span>
                                <x-filament::badge :color="$site['status']->getColor()" size="sm" style="display:inline-flex;margin-inline-start:.3rem">{{ $site['status']->getLabel() }}</x-filament::badge>
                            </td>
                            @if ($site['error'])
                                <td colspan="8" style="text-align:start;padding:.5rem;color:#ef4444">{{ __('seo.overview.db_error') }}: {{ \Illuminate\Support\Str::limit($site['error'], 120) }}</td>
                            @else
                                <td style="padding:.5rem">
                                    <a href="{{ $site['urls']['health'] }}" style="font-weight:600;color:{{ $site['average'] === null ? 'inherit' : ($site['average'] >= 80 ? '#16a34a' : ($site['average'] >= 50 ? '#d97706' : '#dc2626')) }}">
                                        {{ $site['average'] ?? '—' }}
                                    </a>
                                </td>
                                <td style="padding:.5rem">{{ number_format($site['articles']) }}</td>
                                <td style="padding:.5rem"><a href="{{ $site['urls']['health'] }}" style="color:{{ $site['missing_meta'] > 0 ? '#d97706' : 'inherit' }}">{{ number_format($site['missing_meta']) }}</a></td>
                                <td style="padding:.5rem"><a href="{{ $site['urls']['health'] }}" style="color:{{ $site['missing_alt'] > 0 ? '#d97706' : 'inherit' }}">{{ number_format($site['missing_alt']) }}</a></td>
                                <td style="padding:.5rem"><a href="{{ $site['urls']['not_found'] }}" style="color:{{ $site['not_found'] > 0 ? '#dc2626' : 'inherit' }}">{{ number_format($site['not_found']) }}</a></td>
                                <td style="padding:.5rem"><a href="{{ $site['urls']['redirects'] }}">{{ number_format($site['redirects']) }}</a></td>
                                <td style="text-align:start;padding:.5rem">
                                    <a href="{{ $site['urls']['indexing'] }}">
                                        <x-filament::badge :color="$site['indexable'] ? 'success' : 'danger'" size="sm" style="display:inline-flex">{{ $site['indexable'] ? __('seo.overview.indexed') : __('seo.overview.not_indexed') }}</x-filament::badge>
                                    </a>
                                </td>
                                <td style="text-align:start;padding:.5rem 0">
                                    @if ($site['last_ping'])
                                        <span style="color:{{ $site['last_ping']['ok'] ? '#16a34a' : '#dc2626' }}">{{ $site['last_ping']['status'] ?? __('seo.indexnow.failed') }}</span>
                                        <span style="opacity:.7">{{ $site['last_ping']['at']->diffForHumans() }}</span>
                                    @else
                                        <span style="opacity:.6">{{ $site['indexnow'] ? __('seo.overview.none_yet') : __('seo.overview.off') }}</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="9" style="padding:1rem 0;text-align:center;opacity:.6">{{ __('seo.overview.no_sites') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
