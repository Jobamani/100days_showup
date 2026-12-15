
@props(['notification'])

@php
    $d = $notification->data;
    $actor = $d['actor_name'] ?? 'Someone';
    $title = $d['question_title'] ?? 'a question';
    $isUnread = $notification->read_at === null;

    $type = $d['type'] ?? null;

    $icon = match ($type) {
        'answer.created' => 'message',
        'comment.created' => 'comment',
        'answer.accepted' => 'accepted',
        default => 'notification',
    };
@endphp

<form method="POST" action="{{ route('inbox.read', $notification->id) }}">
    @csrf

    <button type="submit"
        class="group flex w-full items-start gap-4 rounded-xl border p-4 text-left transition duration-200 hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-2 focus:ring-offset-page
        {{ $isUnread
            ? 'border-accent/30 bg-accent/5 hover:border-accent/60'
            : 'border-line bg-surface hover:border-accent/40' }}">

        {{-- Notification icon --}}
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl
            {{ $isUnread ? 'bg-accent/15 text-accent' : 'bg-page text-muted' }}">

            @if ($icon === 'message')
                <svg class="h-5 w-5" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="1.8"
                        d="M8 10h8m-8 4h5m-9 7l1.5-4.5A8 8 0 1119 18H9l-5 3z" />
                </svg>
            @elseif ($icon === 'comment')
                <svg class="h-5 w-5" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="1.8"
                        d="M7 8h10M7 12h6m-9 9l1.5-4.5A8 8 0 1119 18H9l-5 3z" />
                </svg>
            @elseif ($icon === 'accepted')
                <svg class="h-5 w-5" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="1.8"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            @else
                <svg class="h-5 w-5" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="1.8"
                        d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 01-6 0v-1" />
                </svg>
            @endif
        </span>

        {{-- Notification content --}}
        <span class="min-w-0 flex-1">
            <span class="block text-sm leading-6 text-ink {{ $isUnread ? 'font-semibold' : 'font-medium' }}">
                @switch($type)
                    @case('answer.created')
                        <strong>{{ $actor }}</strong> answered your question
                        <span class="text-accent">“{{ $title }}”</span>
                        @break

                    @case('comment.created')
                        <strong>{{ $actor }}</strong> commented on your
                        {{ ($d['target'] ?? 'question') === 'answer' ? 'answer to' : 'question' }}
                        <span class="text-accent">“{{ $title }}”</span>
                        @break

                    @case('answer.accepted')
                        <strong>{{ $actor }}</strong> accepted your answer to
                        <span class="text-accent">“{{ $title }}”</span>
                        @break

                    @default
                        You have a new notification.
                @endswitch
            </span>

            <span class="mt-2 flex items-center gap-2 text-xs text-muted">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="9" stroke-width="1.8" />
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="1.8" d="M12 7v5l3 2" />
                </svg>

                {{ $notification->created_at->diffForHumans() }}
            </span>
        </span>

        {{-- Read/unread indicator --}}
        <span class="flex shrink-0 items-center gap-2 pt-1">
            @if ($isUnread)
                <span class="h-2.5 w-2.5 rounded-full bg-accent"
                    title="Unread notification"></span>
            @else
                <span class="text-xs text-muted">Read</span>
            @endif
        </span>

    </button>
</form>
