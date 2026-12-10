<x-filament-widgets::widget>
    <x-filament::section icon="heroicon-o-sun" :heading="__('newsroom.brief.all_heading')" compact>
        @forelse ($sites as $site)
            <a href="{{ $site['url'] }}" style="display:block;padding:.5rem 0;border-bottom:1px solid rgba(127,127,127,.12)">
                <span style="display:block;font-size:.875rem;font-weight:600">{{ $site['name'] }} <span style="font-weight:400;opacity:.55">· {{ $site['day'] }}</span></span>
                <span dir="ltr" lang="en" style="display:block;font-size:.875rem;text-align:left">{{ $site['headline'] }}</span>
                @foreach ($site['attention'] as $line)
                    <span dir="ltr" lang="en" style="display:block;font-size:.8rem;color:#d97706;text-align:left">• {{ $line }}</span>
                @endforeach
            </a>
        @empty
            <p style="font-size:.875rem;opacity:.65">{{ __('newsroom.brief.all_empty') }}</p>
        @endforelse
    </x-filament::section>
</x-filament-widgets::widget>
