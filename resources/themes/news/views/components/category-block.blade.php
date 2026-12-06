@props(['category', 'articles'])

<section aria-labelledby="section-{{ $category->id }}">
    <x-theme::section-heading :title="$category->name" :url="$category->url()" id="section-{{ $category->id }}" />
    @php($first = $articles->first())
    @if ($first)
        <x-theme::article-card :article="$first" variant="default" />
        <div class="mt-3 border-t border-[var(--rule)]">
            @foreach ($articles->skip(1) as $article)
                <x-theme::article-card :article="$article" variant="compact" />
            @endforeach
        </div>
    @endif
</section>
