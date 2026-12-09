{{-- Site dashboard "Content cleanup". Data from Modules\Seo\Services\ContentCleanupService. --}}
@php($editUrl = fn ($article) => \Modules\Articles\Filament\Resources\Articles\ArticleResource::getUrl('edit', ['record' => $article]))
<x-filament-panels::page>
    <x-filament::section :heading="__('seo.content_cleanup.competing')" :description="__('seo.content_cleanup.competing_help', ['impressions' => \Modules\Seo\Services\ContentCleanupService::MIN_IMPRESSIONS])">
        @forelse ($competing as $group)
            <div style="padding:.6rem 0;border-bottom:1px solid rgba(127,127,127,.15)">
                <div style="font-weight:600">“{{ $group['query'] }}”</div>
                <table style="width:100%;font-size:.85rem;margin-top:.35rem;font-variant-numeric:tabular-nums">
                    <thead><tr style="opacity:.65"><th style="text-align:start">{{ __('seo.content_cleanup.article') }}</th><th style="text-align:end">{{ __('seo.content_cleanup.clicks') }}</th><th style="text-align:end">{{ __('seo.content_cleanup.impressions') }}</th><th style="text-align:end">{{ __('seo.content_cleanup.position') }}</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($group['pages'] as $i => $page)
                            <tr>
                                <td style="padding:.2rem 0"><a href="{{ $editUrl($page['article']) }}" style="text-decoration:underline">{{ $page['article']->title }}</a></td>
                                <td style="text-align:end">{{ number_format($page['clicks']) }}</td>
                                <td style="text-align:end">{{ number_format($page['impressions']) }}</td>
                                <td style="text-align:end">{{ $page['position'] }}</td>
                                <td style="text-align:end">
                                    @if ($i > 0)
                                        {{ ($this->mergeAction)(['from' => $page['article']->id, 'into' => $group['pages'][0]['article']->id]) }}
                                    @else
                                        <span style="font-size:.75rem;opacity:.65">{{ __('seo.content_cleanup.keep') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <p style="opacity:.7">{{ __('seo.content_cleanup.no_competing') }}</p>
        @endforelse
    </x-filament::section>

    {{ $this->table }}
</x-filament-panels::page>
