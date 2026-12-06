@props(['category', 'articles'])

@if ($articles->isNotEmpty())
    <section aria-labelledby="category-{{ $category->id }}" class="border-t-2 pt-3" style="border-color: {{ $category->color ?: 'var(--color-primary)' }}">
        <div class="flex items-baseline justify-between">
            <h2 id="category-{{ $category->id }}" class="text-xl font-bold"><a href="{{ $category->url() }}" class="hover:underline">{{ $category->name }}</a></h2>
            <a href="{{ $category->url() }}" class="text-sm text-[var(--color-primary)] hover:underline">More</a>
        </div>
        <div class="mt-4">
            <x-theme::article-card :article="$articles->first()" variant="default" />
        </div>
        <div class="mt-2">
            @foreach ($articles->skip(1) as $article)
                <x-theme::article-card :article="$article" variant="compact" />
            @endforeach
        </div>
    </section>
@endif
