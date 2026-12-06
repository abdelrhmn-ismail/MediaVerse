@props(['articles', 'columns' => 3])

<div @class(['grid gap-5 sm:grid-cols-2', 'lg:grid-cols-3' => $columns === 3, 'lg:grid-cols-4' => $columns === 4])>
    @foreach ($articles as $article)
        <x-theme::game-card :article="$article" size="md" />
    @endforeach
</div>
