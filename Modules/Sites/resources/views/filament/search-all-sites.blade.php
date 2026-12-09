<x-filament-panels::page>
    <x-filament::section>
        <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
            <x-filament::input
                type="search"
                wire:model.live.debounce.400ms="q"
                :placeholder="__('sites.search_all_sites.placeholder')"
                autofocus
            />
        </x-filament::input.wrapper>
    </x-filament::section>

    @if (mb_strlen(trim($q)) >= 2)
        @forelse ($groups as $group)
            <x-filament::section :heading="$group['name']" :description="trans_choice('sites.search_all_sites.results', count($group['results']), ['count' => count($group['results'])])" compact>
                <div style="display:flex;flex-direction:column">
                    @foreach ($group['results'] as $result)
                        <a href="{{ $result['url'] }}" style="display:flex;align-items:center;gap:.75rem;padding:.5rem 0;border-bottom:1px solid rgba(127,127,127,.12)">
                            <x-filament::badge size="sm" :color="match ($result['type']) { 'Article' => 'primary', 'Category' => 'success', default => 'gray' }">{{ __('sites.search_all_sites.types.'.strtolower($result['type'])) }}</x-filament::badge>
                            <span style="font-weight:500">{{ $result['label'] }}</span>
                            @if ($result['detail'])
                                <span style="opacity:.6;font-size:.8rem">{{ $result['detail'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </x-filament::section>
        @empty
            <p style="opacity:.6;text-align:center;padding:2rem 0">{{ __('sites.search_all_sites.nothing') }}</p>
        @endforelse
    @else
        <p style="opacity:.6;text-align:center;padding:2rem 0">{{ __('sites.search_all_sites.min_chars') }}</p>
    @endif
</x-filament-panels::page>
