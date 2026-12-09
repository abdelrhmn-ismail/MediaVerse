<x-filament-widgets::widget>
    <x-filament::section :heading="__('articles.content_queue.heading')" compact>
        <x-slot name="afterHeader">
            <x-filament::link :href="$createUrl" icon="heroicon-m-plus" size="sm">{{ __('articles.content_queue.new_article') }}</x-filament::link>
        </x-slot>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(15rem,1fr));gap:1.5rem">
            @foreach ($columns as $column)
                <div style="min-width:0">
                    <p style="font-size:.75rem;font-weight:600;text-transform:uppercase;letter-spacing:.04em;margin-bottom:.4rem;color:{{ $column['color'] }}">{{ $column['heading'] }}</p>
                    @forelse ($column['rows'] as $row)
                        <a href="{{ $row['url'] }}" style="display:block;padding:.35rem 0;border-bottom:1px solid rgba(127,127,127,.12)">
                            <span style="display:block;font-size:.875rem;font-weight:500;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $row['title'] }}</span>
                            @if ($row['meta'])
                                <span style="display:block;font-size:.75rem;opacity:.6">{{ $row['meta'] }}</span>
                            @endif
                        </a>
                    @empty
                        <p style="font-size:.875rem;opacity:.6">{{ $column['empty'] }}</p>
                    @endforelse
                </div>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
