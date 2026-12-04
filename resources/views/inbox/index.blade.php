@extends('layouts.app')
@section('content')
    <div class="mx-auto max-w-3xl px-4 py-8">
        <div class="mb-6 flex items-center justify-between">
            <h1 class="font-display text-2xl text-ink">Inbox</h1>

            @if ($unread > 0)
                <form method="POST" action="{{ route('inbox.read-all') }}">
                    @csrf
                    <x-secondary-button type="submit">Mark all as read</x-secondary-button>
                </form>
            @endif
        </div>

        @forelse ($notifications as $notification)
            <div class="mb-3"><x-inbox-item :notification="$notification" /></div>
        @empty
            <x-card>Nothing here yet. Answers, comments and accepted answers show up here.</x-card>
        @endforelse

        {{ $notifications->links() }}
    </div>
@endsection