@props([
    'comments',        // $comments from the article page (CommentService::thread() + notice)
    'tone' => 'light', // light | dark (on dark pages)
])

@php($dark = $tone === 'dark')

@if ($comments['show'])
    <section id="comments" aria-labelledby="comments-title" {{ $attributes }}>
        <h2 id="comments-title" class="text-2xl font-bold">
            Comments
            @if ($comments['count'] > 0)
                <span class="font-normal opacity-60">({{ $comments['count'] }})</span>
            @endif
        </h2>

        @if ($comments['notice'])
            <p role="status" class="mt-4 rounded border px-4 py-3 text-sm {{ $dark ? 'border-emerald-400/30 bg-emerald-400/10 text-emerald-200' : 'border-emerald-200 bg-emerald-50 text-emerald-800' }}">{{ $comments['notice'] }}</p>
        @endif

        @if ($comments['items']->isNotEmpty())
            <ol class="mt-6 space-y-8">
                @foreach ($comments['items'] as $comment)
                    <li>
                        <x-theme::comment :comment="$comment" />

                        @if ($comment->replies->isNotEmpty())
                            <ol class="mt-5 ml-5 space-y-5 border-l-2 pl-5 sm:ml-12 {{ $dark ? 'border-white/10' : 'border-gray-200' }}">
                                @foreach ($comment->replies as $reply)
                                    <li><x-theme::comment :comment="$reply" /></li>
                                @endforeach
                            </ol>
                        @endif

                        @if ($comments['open'])
                            <details class="mt-3 ml-13">
                                <summary class="cursor-pointer text-sm font-semibold text-[var(--color-primary)]">Reply</summary>
                                <x-theme::comment-form :comments="$comments" :parent="$comment" :tone="$tone" class="mt-3" />
                            </details>
                        @endif
                    </li>
                @endforeach
            </ol>
        @elseif ($comments['open'])
            <p class="mt-4 opacity-70">No comments yet. Be the first to share your thoughts.</p>
        @endif

        @if ($comments['open'])
            <div id="comment-form" class="mt-10">
                <h3 class="text-lg font-semibold">Leave a comment</h3>

                @if ($errors->comment->any())
                    <div role="alert" class="mt-4 rounded border px-4 py-3 text-sm {{ $dark ? 'border-red-400/30 bg-red-400/10 text-red-200' : 'border-red-200 bg-red-50 text-red-700' }}">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->comment->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <x-theme::comment-form :comments="$comments" :tone="$tone" class="mt-4" />
            </div>
        @else
            <p class="mt-8 opacity-70">Comments are closed.</p>
        @endif
    </section>
@endif
