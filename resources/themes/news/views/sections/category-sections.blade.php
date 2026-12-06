@if (isset($sections) && $sections->isNotEmpty())
    <div class="grid gap-x-8 gap-y-12 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($sections as $section)
            <x-theme::category-block :category="$section['category']" :articles="$section['articles']" />
        @endforeach
    </div>
@endif
