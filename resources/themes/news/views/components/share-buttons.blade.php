@props(['url', 'title'])

<div class="ui flex flex-wrap items-center gap-x-4 gap-y-2 text-xs uppercase tracking-widest">
    <span class="font-bold">Share</span>
    <a href="https://x.com/intent/post?url={{ urlencode($url) }}&text={{ urlencode($title) }}" target="_blank" rel="noopener" class="hover:text-[var(--color-primary)]">X</a>
    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($url) }}" target="_blank" rel="noopener" class="hover:text-[var(--color-primary)]">Facebook</a>
    <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($url) }}" target="_blank" rel="noopener" class="hover:text-[var(--color-primary)]">LinkedIn</a>
    <a href="https://wa.me/?text={{ urlencode($title.' '.$url) }}" target="_blank" rel="noopener" class="hover:text-[var(--color-primary)]">WhatsApp</a>
    <a href="https://t.me/share/url?url={{ urlencode($url) }}&text={{ urlencode($title) }}" target="_blank" rel="noopener" class="hover:text-[var(--color-primary)]">Telegram</a>
    <button type="button" data-copy-url="{{ $url }}" class="uppercase tracking-widest hover:text-[var(--color-primary)]">Copy link</button>
</div>
