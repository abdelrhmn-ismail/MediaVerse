<div style="font-size:.875rem">
    <p style="opacity:.7;margin-bottom:.75rem">
        {{ $record->subjectName() }} #{{ $record->subject_id }} ·
        {{ $record->admin_name ?? __('activity.changes.unknown_admin') }} ·
        {{ $record->created_at?->translatedFormat('j M Y H:i') }}
    </p>

    @if (empty($record->changes))
        <p style="opacity:.6">{{ __('activity.changes.none') }}</p>
    @else
        <table style="width:100%;border-collapse:collapse">
            <thead>
                <tr style="text-align:start;opacity:.6;font-size:.75rem;text-transform:uppercase">
                    <th style="padding:.4rem 0;font-weight:500;width:25%">{{ __('activity.changes.field') }}</th>
                    <th style="padding:.4rem .5rem;font-weight:500">{{ __('activity.changes.before') }}</th>
                    <th style="padding:.4rem 0;font-weight:500">{{ __('activity.changes.after') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($record->changes as $field => $change)
                    <tr style="border-top:1px solid rgba(127,127,127,.15);vertical-align:top">
                        <td style="padding:.45rem 0;font-weight:600">{{ \Illuminate\Support\Str::headline($field) }}</td>
                        <td style="padding:.45rem .5rem;color:#ef4444;word-break:break-word">{{ is_bool($change['old'] ?? null) ? (($change['old']) ? __('common.yes') : __('common.no')) : ($change['old'] ?? '—') }}</td>
                        <td style="padding:.45rem 0;color:#10b981;word-break:break-word">{{ is_bool($change['new'] ?? null) ? (($change['new']) ? __('common.yes') : __('common.no')) : ($change['new'] ?? '—') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
