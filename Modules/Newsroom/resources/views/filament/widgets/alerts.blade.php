<x-filament-widgets::widget>
    <x-filament::section icon="heroicon-o-bell-alert" :heading="__('newsroom.alerts.heading')" compact>
        <x-slot name="afterHeader">
            <x-filament::link tag="button" wire:click="closeAll" icon="heroicon-m-check" size="sm" color="gray">{{ __('newsroom.alerts.close_all') }}</x-filament::link>
        </x-slot>

        @forelse ($alerts as $alert)
            <div wire:key="alert-{{ $alert->id }}" style="display:flex;gap:.75rem;align-items:flex-start;padding:.5rem 0;border-bottom:1px solid rgba(127,127,127,.12)">
                <div style="flex:1;min-width:0">
                    <div style="display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;margin-bottom:.2rem">
                        <x-filament::badge :color="$alert->kind->getColor()" size="sm">{{ $alert->kind->getLabel() }}</x-filament::badge>
                        <span style="font-size:.75rem;opacity:.55">{{ $alert->created_at->diffForHumans() }}</span>
                    </div>
                    {{-- Alerts are written in English (like the AI's other texts). --}}
                    <div dir="ltr" lang="en" style="text-align:left">
                        <p style="font-size:.875rem;font-weight:500">
                            @if ($alert->url)
                                <a href="{{ tenant()?->url($alert->url) }}" target="_blank" rel="noopener" style="text-decoration:underline">{{ $alert->title }}</a>
                            @else
                                {{ $alert->title }}
                            @endif
                        </p>
                        @if ($alert->reason)
                            <p style="font-size:.8rem;opacity:.75;margin-top:.15rem">{{ $alert->reason }}</p>
                        @endif
                    </div>
                </div>
                <x-filament::icon-button icon="heroicon-m-x-mark" color="gray" size="sm" wire:click="close({{ $alert->id }})" :label="__('newsroom.alerts.close')" />
            </div>
        @empty
            <p style="font-size:.875rem;opacity:.65">{{ __('newsroom.alerts.empty') }}</p>
        @endforelse
    </x-filament::section>
</x-filament-widgets::widget>
