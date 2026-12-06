@props(['url', 'title'])

<div class="flex flex-wrap items-center gap-2 text-sm">
    <span class="font-semibold">Share:</span>
    <a href="https://x.com/intent/post?url={{ urlencode($url) }}&text={{ urlencode($title) }}" target="_blank" rel="noopener" class="rounded border border-gray-300 px-3 py-1 hover:bg-gray-50">X</a>
    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($url) }}" target="_blank" rel="noopener" class="rounded border border-gray-300 px-3 py-1 hover:bg-gray-50">Facebook</a>
    <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($url) }}" target="_blank" rel="noopener" class="rounded border border-gray-300 px-3 py-1 hover:bg-gray-50">LinkedIn</a>
    <a href="https://wa.me/?text={{ urlencode($title.' '.$url) }}" target="_blank" rel="noopener" class="rounded border border-gray-300 px-3 py-1 hover:bg-gray-50">WhatsApp</a>
    <a href="https://t.me/share/url?url={{ urlencode($url) }}&text={{ urlencode($title) }}" target="_blank" rel="noopener" class="rounded border border-gray-300 px-3 py-1 hover:bg-gray-50">Telegram</a>
    <button type="button" data-copy-url="{{ $url }}" class="rounded border border-gray-300 px-3 py-1 hover:bg-gray-50">Copy link</button>
</div>
