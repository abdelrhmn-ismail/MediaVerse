{{-- Site dashboard "Search Console". Data comes from Modules\Seo\Services\SearchConsoleReportService. --}}
@php($editUrl = fn ($article) => \Modules\Articles\Filament\Resources\Articles\ArticleResource::getUrl('edit', ['record' => $article]))
<x-filament-panels::page>
    @if (! $report['has_credentials'] || $report['last_date'] === null)
        <x-filament::section :heading="__('seo.search_console.setup')" compact>
            <ol style="list-style:decimal;padding-inline-start:1.25rem;line-height:1.8">
                <li @if ($report['has_credentials']) style="opacity:.55;text-decoration:line-through" @endif>{{ __('seo.search_console.step_key') }}</li>
                <li>{{ __('seo.search_console.step_user') }}</li>
                <li>{{ __('seo.search_console.step_property', ['property' => $report['property'] ?? '—']) }}</li>
                <li>{{ __('seo.search_console.step_sync') }}</li>
            </ol>
        </x-filament::section>
    @endif

    @if ($report['totals'])
        @php($c = $report['totals']['current'])
        @php($p = $report['totals']['previous'])
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(12rem,1fr));gap:1rem">
            @foreach ([
                ['label' => __('seo.search_console.clicks'), 'now' => $c['clicks'], 'before' => $p['clicks']],
                ['label' => __('seo.search_console.impressions'), 'now' => $c['impressions'], 'before' => $p['impressions']],
            ] as $stat)
                <x-filament::section compact>
                    <div style="font-size:.8rem;opacity:.65">{{ $stat['label'] }} · {{ __('seo.search_console.last_28_days') }}</div>
                    <div style="font-size:1.6rem;font-weight:700;font-variant-numeric:tabular-nums">{{ number_format($stat['now']) }}</div>
                    @if ($stat['before'] > 0)
                        @php($change = (int) round(($stat['now'] - $stat['before']) / $stat['before'] * 100))
                        <div style="font-size:.8rem;color:{{ $change >= 0 ? '#16a34a' : '#dc2626' }}">{{ $change >= 0 ? '+' : '' }}{{ $change }}% {{ __('seo.search_console.vs_before') }}</div>
                    @endif
                </x-filament::section>
            @endforeach
            <x-filament::section compact>
                <div style="font-size:.8rem;opacity:.65">{{ __('seo.search_console.position') }}</div>
                <div style="font-size:1.6rem;font-weight:700;font-variant-numeric:tabular-nums">{{ $c['position'] ?? '—' }}</div>
                <div style="font-size:.8rem;opacity:.65">{{ __('seo.search_console.data_until', ['date' => $report['last_date']->translatedFormat('j M Y')]) }}</div>
            </x-filament::section>
        </div>

        <x-filament::section :heading="__('seo.search_console.striking')" :description="__('seo.search_console.striking_help')" compact>
            <table style="width:100%;font-size:.85rem;border-collapse:collapse">
                <thead>
                    <tr style="opacity:.6;font-size:.7rem;text-transform:uppercase;text-align:end">
                        <th style="text-align:start;padding:.4rem 0;font-weight:500">{{ __('seo.search_console.query') }}</th>
                        <th style="text-align:start;padding:.4rem .5rem;font-weight:500">{{ __('seo.search_console.article') }}</th>
                        <th style="padding:.4rem .5rem;font-weight:500">{{ __('seo.search_console.position') }}</th>
                        <th style="padding:.4rem .5rem;font-weight:500">{{ __('seo.search_console.impressions') }}</th>
                        <th style="padding:.4rem 0;font-weight:500"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['striking'] as $row)
                        <tr style="border-top:1px solid rgba(127,127,127,.15);text-align:end;font-variant-numeric:tabular-nums">
                            <td style="text-align:start;padding:.45rem 0;font-weight:600">{{ $row['query'] }}</td>
                            <td style="text-align:start;padding:.45rem .5rem">
                                @if ($row['article'])
                                    <a href="{{ $editUrl($row['article']) }}" style="text-decoration:underline">{{ \Illuminate\Support\Str::limit($row['article']->title, 70) }}</a>
                                @else
                                    <span style="opacity:.7">{{ $row['path'] }}</span>
                                @endif
                            </td>
                            <td style="padding:.45rem .5rem">{{ $row['position'] }}</td>
                            <td style="padding:.45rem .5rem">{{ number_format($row['impressions']) }}</td>
                            <td style="padding:.45rem 0;white-space:nowrap">@if ($row['article']) {{ ($this->suggestAction)(['path' => $row['path']]) }} {{ ($this->sectionAction)(['path' => $row['path'], 'query' => $row['query'], 'position' => $row['position'], 'impressions' => $row['impressions']]) }} @endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="padding:.8rem 0;text-align:center;opacity:.6">{{ __('seo.search_console.none') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>

        <x-filament::section :heading="__('seo.search_console.weak')" :description="__('seo.search_console.weak_help')" compact>
            <table style="width:100%;font-size:.85rem;border-collapse:collapse">
                <thead>
                    <tr style="opacity:.6;font-size:.7rem;text-transform:uppercase;text-align:end">
                        <th style="text-align:start;padding:.4rem 0;font-weight:500">{{ __('seo.search_console.query') }}</th>
                        <th style="text-align:start;padding:.4rem .5rem;font-weight:500">{{ __('seo.search_console.best_page') }}</th>
                        <th style="padding:.4rem .5rem;font-weight:500">{{ __('seo.search_console.position') }}</th>
                        <th style="padding:.4rem .5rem;font-weight:500">{{ __('seo.search_console.impressions') }}</th>
                        <th style="padding:.4rem 0;font-weight:500"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['weak'] as $row)
                        <tr style="border-top:1px solid rgba(127,127,127,.15);text-align:end;font-variant-numeric:tabular-nums">
                            <td style="text-align:start;padding:.45rem 0;font-weight:600">{{ $row['query'] }}</td>
                            <td style="text-align:start;padding:.45rem .5rem">
                                @if ($row['article'])
                                    <a href="{{ $editUrl($row['article']) }}" style="text-decoration:underline">{{ \Illuminate\Support\Str::limit($row['article']->title, 60) }}</a>
                                @else
                                    <span style="opacity:.7">{{ $row['path'] ?? '—' }}</span>
                                @endif
                            </td>
                            <td style="padding:.45rem .5rem">{{ $row['position'] }}</td>
                            <td style="padding:.45rem .5rem">{{ number_format($row['impressions']) }}</td>
                            <td style="padding:.45rem 0">{{ ($this->writeAction)(['query' => $row['query'], 'impressions' => $row['impressions']]) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="padding:.8rem 0;text-align:center;opacity:.6">{{ __('seo.search_console.none') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>

        <x-filament::section :heading="__('seo.search_console.decaying')" :description="__('seo.search_console.decaying_help')" compact>
            <table style="width:100%;font-size:.85rem;border-collapse:collapse">
                <thead>
                    <tr style="opacity:.6;font-size:.7rem;text-transform:uppercase;text-align:end">
                        <th style="text-align:start;padding:.4rem 0;font-weight:500">{{ __('seo.search_console.article') }}</th>
                        <th style="padding:.4rem .5rem;font-weight:500">{{ __('seo.search_console.clicks_before') }}</th>
                        <th style="padding:.4rem .5rem;font-weight:500">{{ __('seo.search_console.clicks_now') }}</th>
                        <th style="padding:.4rem 0;font-weight:500"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['decaying'] as $row)
                        <tr style="border-top:1px solid rgba(127,127,127,.15);text-align:end;font-variant-numeric:tabular-nums">
                            <td style="text-align:start;padding:.45rem 0">
                                @if ($row['article'])
                                    <a href="{{ $editUrl($row['article']) }}" style="text-decoration:underline">{{ \Illuminate\Support\Str::limit($row['article']->title, 80) }}</a>
                                @else
                                    <span style="opacity:.7">{{ $row['path'] }}</span>
                                @endif
                            </td>
                            <td style="padding:.45rem .5rem">{{ number_format($row['before']) }}</td>
                            <td style="padding:.45rem .5rem;color:#dc2626">{{ number_format($row['now']) }} ({{ $row['change'] }}%)</td>
                            <td style="padding:.45rem 0">@if ($row['article']) {{ ($this->suggestAction)(['path' => $row['path']]) }} @endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="padding:.8rem 0;text-align:center;opacity:.6">{{ __('seo.search_console.none') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>

        <x-filament::section :heading="__('seo.search_console.not_indexed')" :description="__('seo.search_console.not_indexed_help')" compact>
            <table style="width:100%;font-size:.85rem;border-collapse:collapse">
                <tbody>
                    @forelse ($report['not_indexed'] as $row)
                        <tr style="border-top:1px solid rgba(127,127,127,.15)">
                            <td style="padding:.45rem 0">
                                @if ($row['article'])
                                    <a href="{{ $editUrl($row['article']) }}" style="text-decoration:underline">{{ \Illuminate\Support\Str::limit($row['article']->title, 80) }}</a>
                                @else
                                    <span style="opacity:.7">{{ $row['path'] }}</span>
                                @endif
                            </td>
                            <td style="padding:.45rem .5rem;color:#d97706">{{ $row['coverage'] ?? $row['verdict'] }}</td>
                            <td style="padding:.45rem 0;text-align:end;opacity:.65">{{ $row['checked_at']?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="padding:.8rem 0;text-align:center;opacity:.6">{{ __('seo.search_console.all_indexed') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>

        <x-filament::section :heading="__('seo.search_console.top')" compact>
            <table style="width:100%;font-size:.85rem;border-collapse:collapse">
                <thead>
                    <tr style="opacity:.6;font-size:.7rem;text-transform:uppercase;text-align:end">
                        <th style="text-align:start;padding:.4rem 0;font-weight:500">{{ __('seo.search_console.page') }}</th>
                        <th style="padding:.4rem .5rem;font-weight:500">{{ __('seo.search_console.clicks') }}</th>
                        <th style="padding:.4rem .5rem;font-weight:500">{{ __('seo.search_console.impressions') }}</th>
                        <th style="padding:.4rem 0;font-weight:500">{{ __('seo.search_console.position') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['top'] as $row)
                        <tr style="border-top:1px solid rgba(127,127,127,.15);text-align:end;font-variant-numeric:tabular-nums">
                            <td style="text-align:start;padding:.45rem 0">{{ $row['article'] ? \Illuminate\Support\Str::limit($row['article']->title, 80) : $row['path'] }}</td>
                            <td style="padding:.45rem .5rem">{{ number_format($row['clicks']) }}</td>
                            <td style="padding:.45rem .5rem">{{ number_format($row['impressions']) }}</td>
                            <td style="padding:.45rem 0">{{ $row['position'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-filament::section>
    @endif

</x-filament-panels::page>
