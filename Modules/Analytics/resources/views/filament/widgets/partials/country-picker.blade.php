<div style="margin-bottom:.75rem;max-width:18rem">
    <x-filament::input.wrapper>
        <x-filament::input.select wire:model.live="country" :aria-label="__('analytics.labels.country')">
            <option value="">{{ __('analytics.widgets.all_countries') }}</option>
            @foreach ($countries as $code => $name)
                <option value="{{ $code }}">{{ $name }}</option>
            @endforeach
        </x-filament::input.select>
    </x-filament::input.wrapper>
</div>
