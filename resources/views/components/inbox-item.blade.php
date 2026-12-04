@props(['notification'])

@php
    $d = $notification->data;
    $actor = $d['actor_name'] ?? 'Someone';
    $title = $d['question_title'] ?? 'a question';
    $isUnread = $notification->read_at === null;
@endphp

<form method="POST" action="{{ route('inbox.read', $notification->id) }}">
    @csrf
    <button type="submit"
            class="flex w-full items-start gap-3 rounded-lg border border-line bg-surface p-4 text-left hover:border-accent">
        <span class="mt-2 h-2 w-2 shrink-0 rounded-full {{ $isUnread ? 'bg-accent' : 'bg-transparent' }}"></span>
        <span class="flex-1">
            <span class="block text-ink {{ $isUnread ? 'font-medium' : '' }}">
                @switch($d['type'] ?? null)
                    @case('answer.created')
                        <strong>{{ $actor }}</strong> answered your question “{{ $title }}”
                        @break
                    @case('comment.created')
                        <strong>{{ $actor }}</strong> commented on your {{ ($d['target'] ?? 'question') === 'answer' ? 'answer to' : 'question' }} “{{ $title }}”
                        @break
                    @case('answer.accepted')
                        <strong>{{ $actor }}</strong> accepted your answer to “{{ $title }}”
                        @break
                    @default
                        You have a new notification
                @endswitch
            </span>
            <span class="block text-sm text-muted">{{ $notification->created_at->diffForHumans() }}</span>
        </span>
    </button>
</form>