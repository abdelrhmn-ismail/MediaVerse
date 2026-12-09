{{-- robots.txt preview on the "robots.txt & crawlers" page. Data comes from Modules\Seo\Filament\Pages\RobotsSettings. --}}
<div style="display: grid; gap: 0.5rem;">
    <pre style="margin: 0; padding: 1rem; border-radius: 0.75rem; border: 1px solid rgb(127 127 127 / 0.25); background: rgb(127 127 127 / 0.06); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.8rem; line-height: 1.5; white-space: pre-wrap; overflow-x: auto;">{{ $content }}</pre>

    @if ($url)
        <a href="{{ $url }}" target="_blank" rel="noopener" style="font-size: 0.85rem; text-decoration: underline; opacity: 0.8;">{{ __('seo.robots_settings.open_live') }}: {{ $url }}</a>
    @endif
</div>
