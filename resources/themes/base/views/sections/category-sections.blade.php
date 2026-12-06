@if ($sections->isNotEmpty())
    <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($sections as $section)
            <x-theme::category-block :category="$section['category']" :articles="$section['articles']" />
        @endforeach
    </div>
@endif
