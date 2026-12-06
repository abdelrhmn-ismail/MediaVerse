@if (isset($breaking) && $breaking->isNotEmpty())
    <div class="breaking" role="region" aria-label="Breaking news">
        <div class="mx-auto max-w-7xl px-4 flex items-stretch">
            <span class="breaking-label">Breaking</span>
            <div class="breaking-track">
                <ul class="breaking-items">
                    @foreach ($breaking as $item)
                        <li><a href="{{ $item->url() }}" class="hover:underline">{{ $item->title }}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif
