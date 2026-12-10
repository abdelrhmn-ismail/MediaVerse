<x-filament-widgets::widget>
    <x-filament::section icon="heroicon-o-sun" compact>
        <x-slot name="heading">
            {{ $brief ? __('newsroom.brief.heading', ['day' => $brief->day->translatedFormat('l j M')]) : __('newsroom.brief.heading_empty') }}
        </x-slot>

        @if ($canAct)
            <x-slot name="afterHeader">
                <x-filament::link tag="button" wire:click="writeNow" wire:loading.attr="disabled" wire:target="writeNow" icon="heroicon-m-arrow-path" size="sm">
                    <span wire:loading.remove wire:target="writeNow">{{ $brief ? __('newsroom.brief.make_again') : __('newsroom.brief.make') }}</span>
                    <span wire:loading wire:target="writeNow">{{ __('newsroom.brief.making') }}</span>
                </x-filament::link>
            </x-slot>
        @endif

        @if (! $brief)
            <p style="font-size:.875rem;opacity:.65">{{ __('newsroom.brief.empty') }}</p>
        @else
            {{-- The brief is written in English (like the AI's other texts). --}}
            <div dir="ltr" lang="en" style="text-align:left">
                <p style="font-size:1rem;font-weight:600;margin-bottom:.75rem">{{ $brief->headline }}</p>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(15rem,1fr));gap:1.25rem">
                    @foreach ($parts as $part)
                        <div style="min-width:0">
                            <p dir="auto" style="font-size:.75rem;font-weight:600;text-transform:uppercase;letter-spacing:.04em;margin-bottom:.35rem;color:{{ $part['color'] }}">{{ $part['title'] }}</p>
                            <ul style="margin:0;padding-left:1rem;list-style:disc">
                                @foreach ($part['lines'] as $line)
                                    <li style="font-size:.875rem;margin:.2rem 0">{{ $line }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>

            @if (($brief->actions ?? []) !== [])
                <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-top:1rem">
                    @foreach ($brief->actions as $i => $action)
                        @if (isset($action['done']))
                            <x-filament::badge color="success" icon="heroicon-m-check">
                                <span dir="ltr">{{ $action['done'] }}</span>
                            </x-filament::badge>
                        @elseif ($action['kind'] === 'review')
                            <x-filament::button tag="a" :href="$reviewUrl" size="sm" color="gray" icon="heroicon-m-clipboard-document-check">
                                {{ trans_choice('newsroom.brief.review', $action['count'], ['count' => $action['count']]) }}
                            </x-filament::button>
                        @elseif ($canAct)
                            <x-filament::button size="sm" wire:click="act({{ $i }})" wire:loading.attr="disabled" wire:target="act({{ $i }})"
                                :icon="$action['kind'] === 'refreshes' ? 'heroicon-m-arrow-path' : 'heroicon-m-pencil-square'"
                                :color="$action['kind'] === 'refreshes' ? 'primary' : 'info'">
                                @if ($action['kind'] === 'refreshes')
                                    {{ trans_choice('newsroom.brief.apply_refreshes', $action['count'], ['count' => $action['count']]) }}
                                @else
                                    {{ __('newsroom.brief.write') }} <span dir="ltr">“{{ \Illuminate\Support\Str::limit($action['query'], 50) }}”</span>
                                @endif
                            </x-filament::button>
                        @endif
                    @endforeach
                </div>
            @endif

            <p style="font-size:.75rem;opacity:.55;margin-top:.75rem">
                {{ $brief->model ? __('newsroom.brief.by_ai', ['model' => $brief->model]) : __('newsroom.brief.by_numbers') }}
                @if ($brief->sent_at)
                    · {{ __('newsroom.brief.sent') }}
                @endif
            </p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
