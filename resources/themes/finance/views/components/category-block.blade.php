@props(['category', 'articles'])

{{-- Home section block: first story with image, the rest as headline links. --}}
<section aria-label="{{ $category->name }}">
    <x-theme::section-heading :title="$category->name" :url="$category->url()" />
    @if ($first = $articles->first())
        <article class="mt-3 pb-3 border-b border-gray-200">
            @if ($first->imageUrl())
                <a href="{{ $first->url() }}" class="block">
                    <x-theme::image :src="$first->imageUrl()" :alt="$first->featured_image_alt ?: $first->title" class="w-full aspect-[16/9] object-cover" />
                </a>
            @endif
            <h3 class="headline mt-2 text-lg"><a href="{{ $first->url() }}">{{ $first->title }}</a></h3>
            <x-theme::byline :article="$first" class="mt-1 text-xs" />
        </article>
    @endif
    <ul class="divide-y divide-gray-200">
        @foreach ($articles->skip(1) as $article)
            <li class="py-2.5">
                <a href="{{ $article->url() }}" class="headline text-[0.9375rem] block">{{ $article->title }}</a>
            </li>
        @endforeach
    </ul>
    @if ($category->children->isNotEmpty())
        <p class="mt-2 text-xs text-gray-500">
            @foreach ($category->children as $child)
                <a href="{{ $child->url() }}" class="hover:underline hover:text-[var(--color-primary)]">{{ $child->name }}</a>@if (! $loop->last)<span aria-hidden="true"> · </span>@endif
            @endforeach
        </p>
    @endif
</section>
