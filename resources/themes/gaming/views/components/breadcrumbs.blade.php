@props(['items' => []])

<nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'text-xs uppercase tracking-wider text-zinc-400']) }}>
    <ol class="flex flex-wrap items-center gap-1.5">
        <li><a href="/" class="hover:text-white">Home</a></li>
        @foreach ($items as [$label, $url])
            <li aria-hidden="true" class="text-zinc-600">/</li>
            <li>
                @if ($url)
                    <a href="{{ $url }}" class="hover:text-white">{{ $label }}</a>
                @else
                    <span aria-current="page" class="text-zinc-200">{{ $label }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
