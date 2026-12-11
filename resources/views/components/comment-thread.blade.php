@props(['comments', 'action'])

<div class="mt-4 space-y-1 border-t border-line pt-3 text-sm" data-comments>
    @foreach ($comments as $comment)
        @if (! $comment->canBeSeenBy(auth()->user()))
            <div class="italic text-muted" data-comment-id="{{ $comment->id }}">[hidden pending review]</div>
            @continue
        @endif
        <div class="text-ink" data-comment-id="{{ $comment->id }}">
            {{ $comment->body }}
            <span class="text-muted">— <a href="{{ $comment->user->profileUrl() }}" class="hover:text-accent">{{ $comment->user->name }}</a> · {{ $comment->created_at->diffForHumans() }}</span>
            @if (auth()->id() === $comment->user_id)
                <form method="POST" action="{{ route('comments.destroy', $comment) }}" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-muted hover:text-accent">delete</button>
                </form>
            @endif
            @if (auth()->check() && auth()->id() !== $comment->user_id)
                <x-report-form :action="route('comments.report', $comment)" />
            @endif
        </div>
    @endforeach

    @auth
        <details class="pt-1">
            <summary class="cursor-pointer text-muted hover:text-accent">Add a comment</summary>
            <form method="POST" action="{{ $action }}" class="mt-2 space-y-2">
                @csrf
                <x-textarea name="comment" rows="2" class="block w-full"></x-textarea>
                <x-primary-button>Comment</x-primary-button>
            </form>
        </details>
    @endauth
</div>