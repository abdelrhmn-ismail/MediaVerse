{{--
    "REVIEW" badge for articles in a Reviews category (or one of its sub-categories).
    There is no review score in the data yet; a real score field would come later and replace this badge.
--}}
@props(['article'])

@if (str_contains($article->category->name, 'Review') || str_contains($article->category->parent?->name ?? '', 'Review'))
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-md bg-gradient-to-r from-[var(--color-primary)] to-[var(--color-accent)] px-2 py-0.5 text-[11px] font-black uppercase tracking-widest text-white']) }}>
        ★ Review
    </span>
@endif
