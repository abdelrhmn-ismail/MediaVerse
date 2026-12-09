{{-- Newsroom control room. Data from Modules\Newsroom\Services\ControlRoomService. --}}
<x-filament-panels::page>
    @if ($pausedEverywhere)
        <x-filament::section compact>
            <span style="color:#dc2626;font-weight:600">{{ __('newsroom.control_room.paused_everywhere') }}</span>
        </x-filament::section>
    @elseif (! $enabled)
        <x-filament::section compact>
            <span style="color:#d97706;font-weight:600">{{ __('newsroom.control_room.off') }}</span>
        </x-filament::section>
    @endif

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(9rem,1fr));gap:.75rem">
        @foreach (['found', 'planned', 'writing', 'held', 'failed', 'review', 'published'] as $stage)
            <x-filament::section compact>
                <div style="font-size:.75rem;opacity:.65">{{ __('newsroom.control_room.pipeline.'.$stage) }}</div>
                <div style="font-size:1.5rem;font-weight:700;font-variant-numeric:tabular-nums;color:{{ in_array($stage, ['held', 'failed'], true) && $pipeline[$stage] > 0 ? '#dc2626' : 'inherit' }}">{{ number_format($pipeline[$stage]) }}</div>
            </x-filament::section>
        @endforeach
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(16rem,1fr));gap:.75rem">
        <x-filament::section compact :heading="__('newsroom.control_room.ai_today')">
            <div style="font-variant-numeric:tabular-nums">
                {{ __('newsroom.control_room.ai_line', ['requests' => number_format($pipeline['ai']['requests']), 'tokens' => number_format($pipeline['ai']['tokens']), 'failed' => number_format($pipeline['ai']['failed'])]) }}
            </div>
        </x-filament::section>
        <x-filament::section compact :heading="__('newsroom.control_room.compare', ['days' => \Modules\Newsroom\Services\ControlRoomService::COMPARE_DAYS])">
            <table style="width:100%;font-size:.85rem;font-variant-numeric:tabular-nums">
                <thead><tr style="opacity:.65"><th style="text-align:start"></th><th style="text-align:end">{{ __('newsroom.control_room.articles') }}</th><th style="text-align:end">{{ __('newsroom.control_room.views') }}</th><th style="text-align:end">{{ __('newsroom.control_room.engaged') }}</th></tr></thead>
                <tbody>
                    @foreach (['ai', 'human'] as $who)
                        <tr>
                            <td>{{ __('newsroom.control_room.'.$who) }}</td>
                            <td style="text-align:end">{{ number_format($compare[$who]['articles']) }}</td>
                            <td style="text-align:end">{{ number_format($compare[$who]['views']) }}</td>
                            <td style="text-align:end">{{ $compare[$who]['engaged'] }}s</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-filament::section>
    </div>

    {{ $this->table }}
</x-filament-panels::page>
