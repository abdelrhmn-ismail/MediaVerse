<x-filament-widgets::widget>
    <x-filament::section :heading="__('analytics.widgets.map')" :description="__('analytics.widgets.map_help')" compact>
        @if (empty($bubbles))
            <p style="opacity:.6;font-size:.875rem;padding:1rem 0;text-align:center">{{ __('analytics.widgets.no_located') }}</p>
        @else
            <div style="display:grid;grid-template-columns:minmax(0,1fr);gap:1rem">
                <svg viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="{{ __('analytics.widgets.map_aria') }}" style="width:100%;height:auto;border-radius:.5rem;background:rgba(99,102,241,.05)">
                    {{-- Grid: every 30° of longitude and latitude, the equator a bit stronger. --}}
                    @for ($lon = -150; $lon <= 150; $lon += 30)
                        @php($x = ($lon + 180) / 360 * $width)
                        <line x1="{{ $x }}" y1="0" x2="{{ $x }}" y2="{{ $height }}" stroke="currentColor" stroke-opacity=".08" />
                    @endfor
                    @foreach ([60, 30, 0, -30] as $lat)
                        @php($y = (75 - $lat) / 133 * $height)
                        <line x1="0" y1="{{ $y }}" x2="{{ $width }}" y2="{{ $y }}" stroke="currentColor" stroke-opacity="{{ $lat === 0 ? '.2' : '.08' }}" @if ($lat === 0) stroke-dasharray="6 6" @endif />
                    @endforeach

                    @foreach ($bubbles as $bubble)
                        <g>
                            <title>{{ __('analytics.widgets.map_bubble', ['country' => $bubble['name'], 'visits' => number_format($bubble['visits']), 'share' => $bubble['share']]) }}</title>
                            <circle cx="{{ $bubble['x'] }}" cy="{{ $bubble['y'] }}" r="{{ $bubble['r'] }}" fill="#6366f1" fill-opacity="{{ $bubble['opacity'] }}" stroke="#4f46e5" stroke-width="1" />
                            @if ($bubble['r'] >= 14)
                                <text x="{{ $bubble['x'] }}" y="{{ $bubble['y'] + 4 }}" text-anchor="middle" font-size="11" font-weight="600" fill="#fff">{{ $bubble['code'] }}</text>
                            @endif
                        </g>
                    @endforeach
                </svg>

                <div style="display:flex;flex-wrap:wrap;gap:.5rem 1.25rem;font-size:.85rem">
                    @foreach ($top as $country)
                        <span><span>{{ $country['flag'] }}</span> {{ $country['name'] }} <strong style="font-variant-numeric:tabular-nums">{{ $country['share'] }}%</strong></span>
                    @endforeach
                </div>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
