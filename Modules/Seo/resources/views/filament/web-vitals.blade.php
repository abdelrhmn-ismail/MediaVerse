{{-- Site dashboard "Core Web Vitals". Data comes from Modules\Seo\Services\WebVitalsService::report(). --}}
@php($names = ['largest_contentful_paint' => 'LCP', 'interaction_to_next_paint' => 'INP', 'cumulative_layout_shift' => 'CLS'])
@php($colors = ['good' => '#16a34a', 'needs_improvement' => '#d97706', 'poor' => '#dc2626'])
@php($format = fn (string $metric, ?float $value): string => $value === null ? '—' : ($metric === 'cumulative_layout_shift' ? number_format($value, 2) : number_format($value / 1000, 2).' s'))
@php($formatMs = fn (?float $value): string => $value === null ? '—' : ($value >= 1000 ? number_format($value / 1000, 1).' s' : number_format($value).' ms'))
<x-filament-panels::page>
    @if (! $report['has_key'])
        <x-filament::section :heading="__('seo.web_vitals.no_key')" compact>
            <p style="opacity:.8">{{ __('seo.web_vitals.no_key_help') }}</p>
        </x-filament::section>
    @elseif ($report['origin'] === null)
        <x-filament::section :heading="__('seo.web_vitals.no_domain')" compact>
            <p style="opacity:.8">{{ __('seo.web_vitals.no_domain_help') }}</p>
        </x-filament::section>
    @else
        @if ($report['error'])
            <x-filament::section compact>
                <p style="color:#dc2626">{{ $report['error'] }}</p>
            </x-filament::section>
        @endif

        <p style="font-size:.85rem;opacity:.7">{{ __('seo.web_vitals.intro') }}</p>

        <x-filament::section :heading="__('seo.web_vitals.whole_site', ['origin' => $report['origin']])" :description="$report['period'] ? __('seo.web_vitals.period', ['period' => $report['period']]) : null" compact>
            @if ($report['site'])
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(12rem,1fr));gap:1rem">
                    @foreach ($names as $metric => $short)
                        @php($row = $report['site'][$metric] ?? null)
                        <div>
                            <div style="font-size:.8rem;opacity:.65">{{ $short }} · {{ __('seo.web_vitals.metric_'.$metric) }}</div>
                            <div style="font-size:1.6rem;font-weight:700;font-variant-numeric:tabular-nums;color:{{ $colors[$row['rating'] ?? ''] ?? 'inherit' }}">{{ $format($metric, $row['p75'] ?? null) }}</div>
                            @if ($row)
                                <div style="font-size:.8rem;color:{{ $colors[$row['rating']] ?? 'inherit' }}">
                                    {{ __('seo.web_vitals.rating_'.$row['rating']) }}
                                    @if ($row['good'] !== null) · {{ __('seo.web_vitals.good_share', ['percent' => (int) round($row['good'] * 100)]) }} @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <p style="opacity:.7">{{ __('seo.web_vitals.no_data_site') }}</p>
            @endif
        </x-filament::section>

        <x-filament::section :heading="__('seo.web_vitals.main_pages')" :description="__('seo.web_vitals.main_pages_help')" compact>
            <table style="width:100%;font-size:.85rem;border-collapse:collapse">
                <thead>
                    <tr style="opacity:.6;font-size:.7rem;text-transform:uppercase;text-align:end">
                        <th style="text-align:start;padding:.4rem 0;font-weight:500">{{ __('seo.web_vitals.page') }}</th>
                        @foreach ($names as $short)
                            <th style="padding:.4rem .5rem;font-weight:500">{{ $short }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['pages'] as $page)
                        <tr style="border-top:1px solid rgba(127,127,127,.15);text-align:end;font-variant-numeric:tabular-nums">
                            <td style="text-align:start;padding:.45rem 0">
                                <a href="{{ $page['url'] }}" target="_blank" rel="noopener" style="text-decoration:underline">{{ $page['url'] === $report['origin'].'/' ? __('seo.web_vitals.home') : \Illuminate\Support\Str::limit($page['label'], 70) }}</a>
                            </td>
                            @if ($page['metrics'])
                                @foreach ($names as $metric => $short)
                                    @php($row = $page['metrics'][$metric] ?? null)
                                    <td style="padding:.45rem .5rem;color:{{ $colors[$row['rating'] ?? ''] ?? 'inherit' }}">{{ $format($metric, $row['p75'] ?? null) }}</td>
                                @endforeach
                            @else
                                <td colspan="3" style="padding:.45rem .5rem;opacity:.6">{{ __('seo.web_vitals.no_data_page') }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="4" style="padding:.8rem 0;text-align:center;opacity:.6">{{ __('seo.web_vitals.no_pages') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if ($report['checked_at'])
                <p style="margin-top:.5rem;font-size:.75rem;opacity:.6">{{ __('seo.web_vitals.checked', ['time' => $report['checked_at']->diffForHumans()]) }}</p>
            @endif
        </x-filament::section>
    @endif

    @if ($report['tests'] !== [])
        <x-filament::section :heading="__('seo.web_vitals.tests')" :description="__('seo.web_vitals.tests_help')" compact>
            <table style="width:100%;font-size:.85rem;border-collapse:collapse">
                <thead>
                    <tr style="opacity:.6;font-size:.7rem;text-transform:uppercase;text-align:end">
                        <th style="text-align:start;padding:.4rem 0;font-weight:500">{{ __('seo.web_vitals.page') }}</th>
                        <th style="padding:.4rem .5rem;font-weight:500">{{ __('seo.web_vitals.score') }}</th>
                        <th style="padding:.4rem .5rem;font-weight:500">LCP</th>
                        <th style="padding:.4rem .5rem;font-weight:500">CLS</th>
                        <th style="padding:.4rem .5rem;font-weight:500">TBT</th>
                        <th style="padding:.4rem .5rem;font-weight:500">FCP</th>
                        <th style="padding:.4rem 0;font-weight:500"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['tests'] as $test)
                        @php($score = $test['score'])
                        <tr style="border-top:1px solid rgba(127,127,127,.15);text-align:end;font-variant-numeric:tabular-nums">
                            <td style="text-align:start;padding:.45rem 0"><a href="{{ $test['url'] }}" target="_blank" rel="noopener" style="text-decoration:underline">{{ \Illuminate\Support\Str::limit($test['url'], 70) }}</a></td>
                            <td style="padding:.45rem .5rem;font-weight:700;color:{{ $score === null ? 'inherit' : ($score >= 90 ? $colors['good'] : ($score >= 50 ? $colors['needs_improvement'] : $colors['poor'])) }}">{{ $score ?? '—' }}</td>
                            <td style="padding:.45rem .5rem">{{ $formatMs($test['lab']['largest_contentful_paint'] ?? null) }}</td>
                            <td style="padding:.45rem .5rem">{{ isset($test['lab']['cumulative_layout_shift']) ? number_format((float) $test['lab']['cumulative_layout_shift'], 2) : '—' }}</td>
                            <td style="padding:.45rem .5rem">{{ $formatMs($test['lab']['total_blocking_time'] ?? null) }}</td>
                            <td style="padding:.45rem .5rem">{{ $formatMs($test['lab']['first_contentful_paint'] ?? null) }}</td>
                            <td style="padding:.45rem 0;opacity:.65">{{ \Illuminate\Support\Carbon::parse($test['at'])->diffForHumans() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-filament::section>
    @endif
</x-filament-panels::page>
