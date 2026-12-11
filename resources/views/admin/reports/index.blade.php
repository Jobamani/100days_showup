<x-app-layout>
    <div class="mx-auto max-w-4xl space-y-6 px-4 py-8">
        <h1 class="font-display text-2xl font-bold text-ink">Reports</h1>
        @if (session('status'))
            <p class="rounded border border-line px-3 py-2 text-sm text-ink">{{ session('status') }}</p>
        @endif
        <nav class="flex gap-4 text-sm">
            @foreach (['open', 'dismissed', 'actioned', 'all'] as $tab)
                <a href="{{ route('admin.reports.index', ['status' => $tab]) }}"
                   class="{{ $status === $tab ? 'font-semibold text-accent' : 'text-muted hover:text-ink' }}">
                    {{ ucfirst($tab) }}
                </a>
            @endforeach
        </nav>

        @forelse ($reports as $report)
            @php
                $target = $report->reportable;
                $kind = match (true) {
                    $target instanceof \App\Models\Question => 'Question',
                    $target instanceof \App\Models\Answer => 'Answer',
                    default => 'Comment',
                };
                $text = $target instanceof \App\Models\Question ? $target->title : $target?->body;
            @endphp
            <x-card>
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-sm text-muted">
                            {{ $report->reason->label() }}
                            · reported by {{ $report->user?->name ?? 'a deleted user' }}
                            · {{ $report->created_at->diffForHumans() }}
                        </p>
                        @if ($target === null)
                            <p class="mt-2 italic text-muted">Content removed</p>
                        @else
                            <p class="mt-2 text-ink"><span class="font-semibold">{{ $kind }}:</span> {{ \Illuminate\Support\Str::limit($text, 140) }}</p>
                        @endif
                        @if ($report->details)
                            <p class="mt-1 text-sm text-muted">“{{ $report->details }}”</p>
                        @endif
                        @php $author = $target?->user; @endphp

                        @if ($report->status === \App\Enums\ReportStatus::Open)
                            <div class="mt-3 flex flex-wrap gap-2">
                                <form method="POST" action="{{ route('admin.reports.dismiss', $report) }}">
                                    @csrf
                                    <x-secondary-button type="submit">Dismiss</x-secondary-button>
                                </form>

                                @if ($target)
                                    <form method="POST" action="{{ route('admin.reports.remove', $report) }}"
                                        onsubmit="return confirm('Remove this content? This cannot be undone.')">
                                        @csrf
                                        <x-secondary-button type="submit">Remove content</x-secondary-button>
                                    </form>

                                    @if ($author && ! $author->isAdmin() && ! $author->isBanned())
                                        <form method="POST" action="{{ route('admin.reports.ban', $report) }}"
                                            onsubmit="return confirm('Ban {{ e($author->name) }}?')">
                                            @csrf
                                            <x-secondary-button type="submit">Ban author</x-secondary-button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        @endif

                        @if ($author && $author->isBanned())
                            <form method="POST" action="{{ route('admin.users.unban', $author) }}" class="mt-2">
                                @csrf
                                @method('DELETE')
                                <x-secondary-button type="submit">Unban author</x-secondary-button>
                            </form>
                        @endif
                    </div>
                    <span class="shrink-0 text-xs text-muted">{{ ucfirst($report->status->value) }}</span>
                    @if ($target?->isHidden())
                        <span class="shrink-0 text-xs font-semibold text-accent">Auto-hidden</span>
                    @endif
                </div>
            </x-card>
        @empty
            <p class="text-muted">No {{ $status === 'all' ? '' : $status }} reports.</p>
        @endforelse

        {{ $reports->links() }}
    </div>
</x-app-layout>