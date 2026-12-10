{{-- AI assistant chat. Answers come from Modules\Newsroom\Services\AssistantService. --}}
<x-filament-panels::page>
    @unless ($configured)
        <x-filament::section compact>
            <span style="color:#d97706;font-weight:600">{{ __('newsroom.assistant.no_ai') }}</span>
        </x-filament::section>
    @endunless

    <x-filament::section>
        <div style="display:flex;flex-direction:column;gap:.75rem;max-height:60vh;overflow-y:auto" id="assistant-messages">
            @forelse ($messages as $item)
                @php($mine = $item['role'] === 'user')
                <div style="display:flex;justify-content:{{ $mine ? 'flex-end' : 'flex-start' }}">
                    <div style="max-width:80%;padding:.6rem .85rem;border-radius:.75rem;white-space:pre-line;line-height:1.5;
                        {{ $mine ? 'background:rgba(59,130,246,.12);' : ($item['kind'] === 'error' ? 'background:rgba(220,38,38,.08);color:#b91c1c;' : ($item['kind'] === 'result' ? 'background:rgba(22,163,74,.08);border:1px solid rgba(22,163,74,.25);' : 'background:rgba(127,127,127,.1);')) }}">{{ $item['text'] }}@if (! $mine && $item['article_id'] && isset($links[$item['article_id']]))
<a href="{{ $links[$item['article_id']] }}" style="text-decoration:underline;font-weight:600">{{ __('newsroom.assistant.open_article') }}</a>@endif</div>
                </div>
            @empty
                <div style="opacity:.7">
                    <p style="margin-bottom:.5rem">{{ __('newsroom.assistant.empty') }}</p>
                    <ul style="list-style:disc;padding-inline-start:1.25rem">
                        @foreach (['example_category', 'example_rewrite', 'example_top', 'example_pause'] as $example)
                            <li>{{ __('newsroom.assistant.'.$example) }}</li>
                        @endforeach
                    </ul>
                </div>
            @endforelse

            <div wire:loading.flex wire:target="send,confirm" style="opacity:.7;align-items:center;gap:.5rem">
                <x-filament::loading-indicator style="width:1rem;height:1rem" />
                {{ __('newsroom.assistant.thinking') }}
            </div>
        </div>

        @if ($pending)
            <div style="margin-top:1rem;padding:.75rem;border:1px solid rgba(217,119,6,.4);border-radius:.75rem;background:rgba(217,119,6,.06)">
                <p style="font-weight:600;margin-bottom:.5rem">{{ $pending['summary'] }}</p>
                <div style="display:flex;gap:.5rem">
                    <x-filament::button color="warning" wire:click="confirm" wire:loading.attr="disabled">{{ __('newsroom.assistant.confirm_button') }}</x-filament::button>
                    <x-filament::button color="gray" wire:click="cancel" wire:loading.attr="disabled">{{ __('newsroom.assistant.cancel_button') }}</x-filament::button>
                </div>
            </div>
        @endif

        <form wire:submit="send" style="margin-top:1rem;display:flex;gap:.5rem;align-items:flex-end">
            <textarea wire:model="message" wire:keydown.ctrl.enter="send" rows="2" maxlength="{{ \Modules\Newsroom\Services\AssistantService::MAX_MESSAGE }}"
                placeholder="{{ __('newsroom.assistant.placeholder') }}"
                style="flex:1;border-radius:.5rem;border:1px solid rgba(127,127,127,.35);padding:.5rem .75rem;background:transparent;resize:vertical"></textarea>
            <x-filament::button type="submit" icon="heroicon-o-paper-airplane" wire:loading.attr="disabled" wire:target="send,confirm">{{ __('newsroom.assistant.send') }}</x-filament::button>
        </form>
        <p style="margin-top:.35rem;font-size:.75rem;opacity:.6">{{ __('newsroom.assistant.help') }}</p>
    </x-filament::section>
</x-filament-panels::page>
