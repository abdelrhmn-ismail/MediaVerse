@props(['comment'])

<article id="comment-{{ $comment->id }}" class="flex gap-3" {{ $attributes }}>
    <span aria-hidden="true" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[var(--color-primary)] text-sm font-bold text-white">{{ $comment->initial() }}</span>
    <div class="min-w-0 flex-1">
        <p class="text-sm">
            <span class="font-semibold">{{ $comment->author_name }}</span>
            <span class="opacity-60"> · <x-theme::time-ago :date="$comment->created_at" /></span>
        </p>
        <div class="mt-1 whitespace-pre-line break-words leading-relaxed">{{ $comment->body }}</div>
    </div>
</article>
