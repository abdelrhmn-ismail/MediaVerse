<x-filament-widgets::widget>
    <div @if ($withFeed) wire:poll.15s @endif>
        <x-filament::section :heading="__('analytics.widgets.right_now')" :description="$withFeed ? __('analytics.widgets.right_now_feed') : __('analytics.widgets.right_now_help')" compact>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(15rem,1fr));gap:1.5rem">
                <div>
                    <div style="display:flex;align-items:center;gap:.5rem">
                        <span style="width:.6rem;height:.6rem;border-radius:9999px;background:#10b981;box-shadow:0 0 0 4px rgba(16,185,129,.2)"></span>
                        <span style="font-size:2.25rem;font-weight:700;font-variant-numeric:tabular-nums">{{ number_format($activeNow) }}</span>
                    </div>
                    <p style="opacity:.65;font-size:.875rem">{{ __('analytics.widgets.visitors_now') }}</p>
                    <p style="opacity:.65;font-size:.875rem;margin-top:.25rem">{{ __('analytics.widgets.half_hour', ['count' => number_format($activeHalfHour)]) }}</p>
                </div>

                <div style="grid-column:span 2 / span 2;min-width:0">
                    <p style="opacity:.6;font-size:.75rem;text-transform:uppercase;letter-spacing:.03em;margin-bottom:.35rem">{{ __('analytics.widgets.pages_on') }}</p>
                    @forelse ($pages as $page)
                        <div style="display:flex;justify-content:space-between;gap:1rem;font-size:.875rem;padding:.2rem 0;border-bottom:1px solid rgba(127,127,127,.12)">
                            <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $page['path'] }}">{{ $page['title'] }}</span>
                            <span style="font-weight:600;font-variant-numeric:tabular-nums">{{ $page['views'] }}</span>
                        </div>
                    @empty
                        <p style="opacity:.6;font-size:.875rem">{{ __('analytics.widgets.nobody') }}</p>
                    @endforelse
                </div>
            </div>

            @if ($withFeed)
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(14rem,1fr));gap:1.5rem;margin-top:1.25rem">
                    @foreach ([__('analytics.widgets.came_from') => $sources, __('analytics.labels.countries') => $countries, __('analytics.labels.devices') => $devices] as $heading => $items)
                        <div>
                            <p style="opacity:.6;font-size:.75rem;text-transform:uppercase;letter-spacing:.03em;margin-bottom:.35rem">{{ $heading }}</p>
                            @forelse ($items as $item)
                                <div style="display:flex;justify-content:space-between;gap:1rem;font-size:.875rem;padding:.2rem 0;border-bottom:1px solid rgba(127,127,127,.12)">
                                    <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ trim($item['flag'].' '.$item['name']) }}</span>
                                    <span style="font-weight:600;font-variant-numeric:tabular-nums">{{ $item['visitors'] }}</span>
                                </div>
                            @empty
                                <p style="opacity:.6;font-size:.875rem">—</p>
                            @endforelse
                        </div>
                    @endforeach
                </div>
            @endif
        </x-filament::section>

        @if ($withFeed)
            <div style="margin-top:1.5rem">
                <x-filament::section :heading="__('analytics.widgets.latest_visits')" compact>
                    @forelse ($visits as $visit)
                        <div style="display:grid;grid-template-columns:4.5rem 9rem 1fr 1fr 3.5rem;gap:.75rem;align-items:center;font-size:.85rem;padding:.4rem 0;border-bottom:1px solid rgba(127,127,127,.12)">
                            <span style="opacity:.6">{{ $visit['time'] }}</span>
                            <span>
                                <span style="display:inline-block;width:.5rem;height:.5rem;border-radius:9999px;background:{{ $visit['sourceColor'] }}"></span>
                                {{ $visit['source'] }}
                                @if ($visit['from'])<span style="opacity:.6;display:block;font-size:.75rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $visit['from'] }}</span>@endif
                            </span>
                            <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ trim($visit['flag'].' '.$visit['place']) }}<span style="opacity:.6;display:block;font-size:.75rem">{{ $visit['device'] }}</span></span>
                            <span style="font-family:ui-monospace,monospace;font-size:.75rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $visit['landing'] }} → {{ $visit['exit'] }}">{{ $visit['landing'] }}@if ($visit['exit'] && $visit['exit'] !== $visit['landing'])<span style="display:block;opacity:.6">{{ __('analytics.widgets.now') }}: {{ $visit['exit'] }}</span>@endif</span>
                            <span style="text-align:end;font-variant-numeric:tabular-nums">{{ __('analytics.widgets.pages_short', ['count' => $visit['pages']]) }} @if ($visit['new'])<span style="display:block;font-size:.65rem;color:#10b981">{{ __('analytics.widgets.new_badge') }}</span>@endif</span>
                        </div>
                    @empty
                        <p style="opacity:.6;font-size:.875rem">{{ __('analytics.widgets.no_visits') }}</p>
                    @endforelse
                </x-filament::section>
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
