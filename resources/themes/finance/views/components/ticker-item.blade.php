@props(['name', 'value', 'change', 'up' => true])

<span class="shrink-0 inline-flex items-center gap-1.5">
    <span class="font-semibold text-white">{{ $name }}</span>
    <span class="tabular-nums">{{ $value }}</span>
    <span class="tabular-nums font-semibold {{ $up ? 'text-emerald-400' : 'text-red-400' }}">
        <span aria-hidden="true">{{ $up ? '▲' : '▼' }}</span>
        <span class="sr-only">{{ $up ? 'up' : 'down' }}</span>
        {{ $change }}
    </span>
</span>
