@php
    $change = function (?float $value, bool $lowerIsBetter = false): string {
        if ($value === null) {
            return '';
        }

        $text = ($value > 0 ? '+' : '').rtrim(rtrim(number_format($value, 1), '0'), '.').'%';
        $good = $lowerIsBetter ? $value <= 0 : $value >= 0;

        return $good ? "▲ {$text}" : "▼ {$text}";
    };
@endphp
<x-mail::message>
# {{ $summary['site'] }}: your week in numbers

{{ $summary['period'] }}, compared with the 7 days before.

<x-mail::table>
| | This week | Change |
|:--|--:|--:|
@foreach ($summary['kpis'] as $kpi)
| {{ $kpi['label'] }} | **{{ $kpi['value'] }}** | {{ $change($kpi['change'], $kpi['lowerIsBetter']) }} |
@endforeach
</x-mail::table>

@if (! empty($summary['articles']))
## Most read articles

<x-mail::table>
| Article | Views | Change |
|:--|--:|--:|
@foreach ($summary['articles'] as $row)
| {{ $row['name'] }} | {{ $row['value'] }} | {{ $change($row['change']) }} |
@endforeach
</x-mail::table>
@endif

@if (! empty($summary['sources']))
## Where readers came from

<x-mail::table>
| Source | Visits | Change |
|:--|--:|--:|
@foreach ($summary['sources'] as $row)
| {{ $row['name'] }} | {{ $row['value'] }} | {{ $change($row['change']) }} |
@endforeach
</x-mail::table>
@endif

@if (! empty($summary['countries']))
## Top countries

<x-mail::table>
| Country | Visits | Change |
|:--|--:|--:|
@foreach ($summary['countries'] as $row)
| {{ $row['name'] }} | {{ $row['value'] }} | {{ $change($row['change']) }} |
@endforeach
</x-mail::table>
@endif

## Goals

<x-mail::table>
| Goal | This week | Change |
|:--|--:|--:|
@foreach ($summary['goals'] as $row)
| {{ $row['name'] }} | {{ $row['value'] }} | {{ $change($row['change']) }} |
@endforeach
</x-mail::table>

@if (! empty($summary['noResults']))
**Searched for but not found:** {{ implode(', ', $summary['noResults']) }}. Ideas for new articles?
@endif

<x-mail::button :url="$summary['dashboardUrl']">
Open the full analytics
</x-mail::button>

Sent every week by MediaVerse for {{ $summary['siteUrl'] }}.
</x-mail::message>
