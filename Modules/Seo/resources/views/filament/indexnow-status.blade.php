{{-- IndexNow key and last pings on the Indexing page. Data comes from Modules\Seo\Filament\Pages\IndexingSettings. --}}
<div style="display: grid; gap: 1rem; font-size: 0.875rem;">
    <div style="display: grid; gap: 0.25rem;">
        <span style="opacity: 0.7;">{{ __('seo.indexnow.key') }}</span>
        <code style="font-family: ui-monospace, monospace;">{{ $key }}</code>
        @if ($keyUrl)
            <a href="{{ $keyUrl }}" target="_blank" rel="noopener" style="text-decoration: underline; opacity: 0.8;">{{ __('seo.indexnow.key_file') }}: {{ $keyUrl }}</a>
        @endif
        <span style="opacity: 0.7;">
            {{ __('seo.indexnow.status') }}:
            <strong style="color: {{ $enabled ? '#16a34a' : '#d97706' }};">{{ $enabled ? __('seo.indexnow.pinging') : __('seo.indexnow.not_pinging') }}</strong>
            @unless ($enabled)
                ({{ __('seo.indexnow.off_reason') }})
            @endunless
        </span>
    </div>

    <div>
        <div style="opacity: 0.7; margin-bottom: 0.4rem;">{{ __('seo.indexnow.last_pings') }}</div>

        @if ($submissions->isEmpty())
            <p style="opacity: 0.7;">{{ __('seo.indexnow.no_pings') }}</p>
        @else
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: start; opacity: 0.6; font-size: 0.75rem; text-transform: uppercase;">
                        <th style="padding: 0.3rem 0; font-weight: 500;">{{ __('seo.indexnow.sent') }}</th>
                        <th style="padding: 0.3rem 0.5rem; font-weight: 500;">{{ __('seo.indexnow.urls') }}</th>
                        <th style="padding: 0.3rem 0.5rem; font-weight: 500;">{{ __('seo.indexnow.answer') }}</th>
                        <th style="padding: 0.3rem 0; font-weight: 500;">{{ __('seo.indexnow.first_url') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($submissions as $submission)
                        <tr style="border-top: 1px solid rgb(127 127 127 / 0.15);">
                            <td style="padding: 0.35rem 0; white-space: nowrap;" title="{{ $submission->created_at }}">{{ $submission->created_at?->diffForHumans() }}</td>
                            <td style="padding: 0.35rem 0.5rem;">{{ number_format($submission->url_count) }}</td>
                            <td style="padding: 0.35rem 0.5rem; white-space: nowrap; color: {{ $submission->isSuccessful() ? '#16a34a' : '#dc2626' }};" title="{{ $submission->error }}">
                                {{ $submission->status_code ?? __('seo.indexnow.failed') }} {{ $submission->isSuccessful() ? 'OK' : '' }}
                            </td>
                            <td style="padding: 0.35rem 0; word-break: break-all; opacity: 0.8;">{{ $submission->first_url }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
