<div style="font-size:.875rem">
    <p style="opacity:.7;margin-bottom:.75rem">
        {{ $record->subjectName() }} #{{ $record->subject_id }} ·
        {{ $record->admin_name ?? 'Unknown admin' }} ·
        {{ $record->created_at?->format('M j, Y H:i') }}
    </p>

    @if (empty($record->changes))
        <p style="opacity:.6">No field changes recorded for this action.</p>
    @else
        <table style="width:100%;border-collapse:collapse">
            <thead>
                <tr style="text-align:left;opacity:.6;font-size:.75rem;text-transform:uppercase">
                    <th style="padding:.4rem 0;font-weight:500;width:25%">Field</th>
                    <th style="padding:.4rem .5rem;font-weight:500">Before</th>
                    <th style="padding:.4rem 0;font-weight:500">After</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($record->changes as $field => $change)
                    <tr style="border-top:1px solid rgba(127,127,127,.15);vertical-align:top">
                        <td style="padding:.45rem 0;font-weight:600">{{ \Illuminate\Support\Str::headline($field) }}</td>
                        <td style="padding:.45rem .5rem;color:#ef4444;word-break:break-word">{{ is_bool($change['old'] ?? null) ? (($change['old']) ? 'Yes' : 'No') : ($change['old'] ?? '—') }}</td>
                        <td style="padding:.45rem 0;color:#10b981;word-break:break-word">{{ is_bool($change['new'] ?? null) ? (($change['new']) ? 'Yes' : 'No') : ($change['new'] ?? '—') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
