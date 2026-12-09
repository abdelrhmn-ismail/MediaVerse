<x-filament-panels::page>
    <div style="display:flex;gap:1rem;font-size:.8rem;opacity:.75">
        <span><span style="display:inline-block;width:.6rem;height:.6rem;border-radius:2px;background:#f59e0b"></span> {{ \Modules\Articles\Enums\ArticleStatus::Scheduled->getLabel() }}</span>
        <span><span style="display:inline-block;width:.6rem;height:.6rem;border-radius:2px;background:#10b981"></span> {{ \Modules\Articles\Enums\ArticleStatus::Published->getLabel() }}</span>
    </div>

    <div style="overflow-x:auto">
        <div style="display:grid;grid-template-columns:repeat(7,minmax(8.5rem,1fr));border-top:1px solid rgba(127,127,127,.25);border-left:1px solid rgba(127,127,127,.25);border-radius:.5rem;overflow:hidden;min-width:60rem">
            @foreach ($weekdays as $weekday)
                <div style="padding:.5rem;font-size:.75rem;font-weight:600;text-transform:uppercase;letter-spacing:.04em;opacity:.7;background:rgba(127,127,127,.08);border-right:1px solid rgba(127,127,127,.25);border-bottom:1px solid rgba(127,127,127,.25)">{{ $weekday }}</div>
            @endforeach

            @foreach ($weeks as $week)
                @foreach ($week as $day)
                    <div style="min-height:7.5rem;padding:.4rem;border-right:1px solid rgba(127,127,127,.25);border-bottom:1px solid rgba(127,127,127,.25);{{ $day['inMonth'] ? '' : 'opacity:.45;' }}{{ $day['isToday'] ? 'box-shadow:inset 0 0 0 2px #6366f1;' : '' }}">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.3rem">
                            <span style="font-weight:{{ $day['isToday'] ? '700' : '500' }};font-size:.85rem;{{ $day['isToday'] ? 'color:#6366f1' : '' }}">{{ $day['day'] }}</span>
                            @if ($day['countLabel'])
                                <span style="font-size:.7rem;opacity:.6">{{ $day['countLabel'] }}</span>
                            @endif
                        </div>

                        @foreach ([['scheduled', '#f59e0b', 'rgba(245,158,11,.12)'], ['published', '#10b981', 'rgba(16,185,129,.12)']] as [$key, $color, $bg])
                            @foreach ($day[$key] as $item)
                                <a href="{{ $item['url'] }}" title="{{ $item['title'] }}" style="display:block;margin-bottom:.2rem;padding:.15rem .35rem;border-left:3px solid {{ $color }};background:{{ $bg }};border-radius:.25rem;font-size:.72rem;line-height:1.25;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                                    <span style="opacity:.6">{{ $item['time'] }}</span> {{ $item['title'] }}
                                </a>
                            @endforeach
                        @endforeach
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
