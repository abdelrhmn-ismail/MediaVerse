@props(['tags'])

@if ($tags->isNotEmpty())
    <ul class="flex flex-wrap gap-2" aria-label="Tags">
        @foreach ($tags as $tag)
            <li><a href="{{ $tag->url() }}" class="inline-block rounded-full bg-gray-100 px-3 py-1 text-sm hover:bg-gray-200">#{{ $tag->name }}</a></li>
        @endforeach
    </ul>
@endif
