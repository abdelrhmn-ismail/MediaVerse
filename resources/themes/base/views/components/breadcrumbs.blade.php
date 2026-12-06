@props(['items' => []])

<nav aria-label="Breadcrumb" class="text-sm text-gray-500">
    <ol class="flex flex-wrap items-center gap-1">
        <li><a href="/" class="hover:underline">Home</a></li>
        @foreach ($items as [$label, $url])
            <li aria-hidden="true">›</li>
            <li>
                @if ($url)
                    <a href="{{ $url }}" class="hover:underline">{{ $label }}</a>
                @else
                    <span aria-current="page" class="text-gray-700">{{ $label }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
