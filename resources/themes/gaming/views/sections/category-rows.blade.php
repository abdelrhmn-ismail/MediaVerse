{{-- One horizontal card row per category. --}}
@foreach ($sections as $section)
    <section aria-labelledby="section-{{ $section['category']->slug }}">
        <x-theme::section-title :title="$section['category']->name" :url="$section['category']->url()" id="section-{{ $section['category']->slug }}" />
        @if ($section['category']->children->isNotEmpty())
            <div class="-mt-2 mb-4 flex flex-wrap gap-2">
                @foreach ($section['category']->children as $child)
                    <x-theme::platform-chip :category="$child" />
                @endforeach
            </div>
        @endif
        <x-theme::card-row :articles="$section['articles']" />
    </section>
@endforeach
