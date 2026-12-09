<x-filament-widgets::widget>
    <x-filament::section :heading="__('analytics.widgets.attention')" :description="__('analytics.widgets.attention_help')" compact>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(18rem,1fr));gap:1rem">
            @foreach ($sites as $site)
                <div style="border:1px solid rgba(127,127,127,.18);border-radius:.75rem;padding:.9rem 1rem">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem">
                        <a href="{{ $site['switchUrl'] }}" style="font-weight:700">{{ $site['name'] }}</a>
                        @if (empty($site['issues']))
                            <x-filament::badge color="success" size="sm">{{ __('analytics.widgets.all_good') }}</x-filament::badge>
                        @else
                            <x-filament::badge color="warning" size="sm">{{ __('analytics.widgets.to_check', ['count' => count($site['issues'])]) }}</x-filament::badge>
                        @endif
                    </div>
                    <p style="opacity:.6;font-size:.75rem;margin:.25rem 0 .5rem">
                        {{ __('analytics.widgets.last_article') }}: {{ $site['last_published'] ?? '—' }} · {{ __('analytics.widgets.seo_average') }}: {{ $site['seo_average'] ?? '—' }}
                    </p>
                    @foreach ($site['issues'] as $issue)
                        <div style="display:flex;gap:.5rem;align-items:flex-start;font-size:.85rem;padding:.2rem 0">
                            <span style="margin-top:.4rem;width:.45rem;height:.45rem;border-radius:9999px;flex-shrink:0;background:{{ ['danger' => '#ef4444', 'warning' => '#f59e0b', 'info' => '#6366f1'][$issue['level']] ?? '#64748b' }}"></span>
                            <span>{{ $issue['text'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
