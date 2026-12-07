<x-filament-widgets::widget>
    <x-filament::section heading="Visits by weekday and hour" :description="'Average visits per day, hours in '.$timezone.'. Darker = busier.'" compact>
        @if ($empty)
            <p style="opacity:.6;font-size:.875rem;padding:1rem 0;text-align:center">No data for this period yet.</p>
        @else
            <div style="overflow-x:auto">
                <table style="border-collapse:separate;border-spacing:2px;font-size:.7rem;min-width:42rem;width:100%">
                    <thead>
                        <tr>
                            <th></th>
                            @for ($hour = 0; $hour < 24; $hour++)
                                <th style="font-weight:500;opacity:.6;text-align:center">{{ $hour % 3 === 0 ? sprintf('%02d', $hour) : '' }}</th>
                            @endfor
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <th style="font-weight:500;text-align:left;padding-right:.5rem;white-space:nowrap;opacity:.75">{{ substr($row['day'], 0, 3) }}</th>
                                @foreach ($row['cells'] as $hour => $cell)
                                    <td title="{{ $row['day'] }} {{ sprintf('%02d:00', $hour) }}: {{ $cell['visits'] }} visits per day"
                                        style="height:1.6rem;border-radius:.25rem;background:rgba(99,102,241,{{ max(0.04, $cell['alpha']) }})"></td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(16rem,1fr));gap:1rem;margin-top:1rem;font-size:.875rem">
                <div>
                    <p style="opacity:.6;font-size:.75rem;text-transform:uppercase;letter-spacing:.03em;margin-bottom:.35rem">Best hours to publish</p>
                    @foreach ($bestHours as $slot)
                        <p><strong>{{ sprintf('%02d:00', $slot['hour']) }}</strong> <span style="opacity:.65">· {{ $slot['visits'] }} visits per day in that hour</span></p>
                    @endforeach
                    <p style="opacity:.55;font-size:.75rem;margin-top:.35rem">Publish shortly before the busiest hours so new articles are fresh when readers arrive.</p>
                </div>
                <div>
                    <p style="opacity:.6;font-size:.75rem;text-transform:uppercase;letter-spacing:.03em;margin-bottom:.35rem">Busiest moments</p>
                    @foreach ($best as $cell)
                        <p>{{ $cell['weekday'] }} {{ sprintf('%02d:00', $cell['hour']) }} <span style="opacity:.65">· {{ $cell['visits'] }} visits</span></p>
                    @endforeach
                </div>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
