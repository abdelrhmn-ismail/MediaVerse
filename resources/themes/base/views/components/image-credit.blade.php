{{-- The photo credit, linked when the article has a credit link (Unsplash asks for a link to the photographer). --}}
@props(['article'])

@if ($article->featured_image_credit_url)
    <a href="{{ $article->featured_image_credit_url }}" rel="nofollow noopener" target="_blank" class="underline decoration-dotted underline-offset-2 hover:text-gray-700">{{ $article->featured_image_credit }}</a>
@else
    {{ $article->featured_image_credit }}
@endif
