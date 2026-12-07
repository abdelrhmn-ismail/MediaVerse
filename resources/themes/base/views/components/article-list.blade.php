@props(['articles', 'variant' => 'horizontal', 'columns' => 3, 'heading' => null])

@if ($heading)
    <h2 class="sr-only">{{ $heading }}</h2>
@endif

@if ($variant === 'default')
    <div @class(["grid gap-8 sm:grid-cols-2", "lg:grid-cols-3" => $columns === 3, "lg:grid-cols-4" => $columns === 4])>
        @foreach ($articles as $article)
            <x-theme::article-card :article="$article" variant="default" />
        @endforeach
    </div>
@else
    <div>
        @foreach ($articles as $article)
            <x-theme::article-card :article="$article" :variant="$variant" />
        @endforeach
    </div>
@endif
