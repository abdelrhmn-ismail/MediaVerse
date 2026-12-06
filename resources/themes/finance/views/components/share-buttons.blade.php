@props(['url', 'title'])

<div class="flex flex-wrap items-center gap-1.5 text-xs">
    <span class="mr-1 font-bold uppercase tracking-wider text-gray-500">Share</span>
    <a href="https://x.com/intent/post?url={{ urlencode($url) }}&text={{ urlencode($title) }}" target="_blank" rel="noopener" class="border border-gray-300 px-2.5 py-1 font-semibold hover:border-gray-900">X</a>
    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($url) }}" target="_blank" rel="noopener" class="border border-gray-300 px-2.5 py-1 font-semibold hover:border-gray-900">Facebook</a>
    <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($url) }}" target="_blank" rel="noopener" class="border border-gray-300 px-2.5 py-1 font-semibold hover:border-gray-900">LinkedIn</a>
    <a href="https://wa.me/?text={{ urlencode($title.' '.$url) }}" target="_blank" rel="noopener" class="border border-gray-300 px-2.5 py-1 font-semibold hover:border-gray-900">WhatsApp</a>
    <a href="mailto:?subject={{ rawurlencode($title) }}&body={{ rawurlencode($url) }}" class="border border-gray-300 px-2.5 py-1 font-semibold hover:border-gray-900">Email</a>
    <button type="button" data-copy-url="{{ $url }}" class="border border-gray-300 px-2.5 py-1 font-semibold hover:border-gray-900">Copy link</button>
</div>
