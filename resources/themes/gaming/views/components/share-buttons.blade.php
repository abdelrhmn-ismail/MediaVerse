@props(['url', 'title'])

<div class="flex flex-wrap items-center gap-2 text-sm">
    <span class="font-display text-lg font-bold uppercase tracking-wide mr-1">Share</span>
    @foreach ([
        'X' => 'https://x.com/intent/post?url='.urlencode($url).'&text='.urlencode($title),
        'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u='.urlencode($url),
        'Reddit' => 'https://www.reddit.com/submit?url='.urlencode($url).'&title='.urlencode($title),
        'WhatsApp' => 'https://wa.me/?text='.urlencode($title.' '.$url),
        'Telegram' => 'https://t.me/share/url?url='.urlencode($url).'&text='.urlencode($title),
    ] as $label => $href)
        <a href="{{ $href }}" target="_blank" rel="noopener" class="rounded-lg bg-white/5 px-3 py-1.5 font-semibold text-zinc-200 ring-1 ring-white/10 hover:bg-[var(--color-primary)] hover:text-white">{{ $label }}</a>
    @endforeach
    <button type="button" data-copy-url="{{ $url }}" class="rounded-lg bg-white/5 px-3 py-1.5 font-semibold text-zinc-200 ring-1 ring-white/10 hover:bg-[var(--color-accent)] hover:text-black">Copy link</button>
</div>
