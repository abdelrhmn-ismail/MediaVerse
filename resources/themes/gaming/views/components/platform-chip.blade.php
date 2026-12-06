{{-- The article's category as a colored chip. Known platforms/sections get their own color. --}}
@props([
    'category',
    'colors' => [
        'pc' => '#f59e0b', 'playstation' => '#2563eb', 'xbox' => '#16a34a', 'nintendo' => '#dc2626', 'mobile' => '#f97316',
        'game-reviews' => '#db2777', 'hardware-reviews' => '#be185d', 'reviews' => '#db2777',
        'walkthroughs' => '#0d9488', 'tips-tricks' => '#0891b2', 'guides' => '#0d9488',
        'esports' => '#7c3aed', 'tournaments' => '#7c3aed', 'teams' => '#6d28d9',
        'industry' => '#52525b', 'studios' => '#52525b', 'business' => '#52525b', 'news' => '#4f46e5',
    ],
])

<a href="{{ $category->url() }}"
   style="background-color: {{ $category->color ?: ($colors[$category->slug] ?? 'var(--color-primary)') }}"
   {{ $attributes->merge(['class' => 'relative z-10 inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider text-white shadow-sm hover:brightness-110']) }}>
    {{ $category->name }}
</a>
