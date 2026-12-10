<x-app-layout>
    <div class="mx-auto max-w-4xl space-y-6 px-4 py-8">
        <h1 class="font-display text-2xl font-bold text-ink">Audit log</h1>

        <nav class="flex flex-wrap gap-4 text-sm">
            <a href="{{ route('admin.audit.index') }}" class="{{ request('action') ? 'text-muted hover:text-ink' : 'font-semibold text-accent' }}">All</a>
            @foreach (\App\Enums\AuditAction::cases() as $case)
                <a href="{{ route('admin.audit.index', ['action' => $case->value]) }}"
                   class="{{ request('action') === $case->value ? 'font-semibold text-accent' : 'text-muted hover:text-ink' }}">
                    {{ $case->label() }}
                </a>
            @endforeach
        </nav>

        @forelse ($logs as $log)
            <x-card>
                <p class="text-sm text-muted">
                    {{ $log->created_at->format('Y-m-d H:i') }} · {{ $log->actor_name }}
                </p>
                <p class="mt-1 font-semibold text-ink">{{ $log->action->label() }}</p>
                <p class="mt-1 text-sm text-muted">
                    @if ($log->report_id) report #{{ $log->report_id }} @endif
                    @if ($log->subject_type) · {{ $log->subject_type }} #{{ $log->subject_id }} @endif
                    @if ($log->target_user_id) · user #{{ $log->target_user_id }} @endif
                </p>
                @if (! empty($log->meta['excerpt']))
                    <p class="mt-1 text-sm text-ink">“{{ $log->meta['excerpt'] }}”</p>
                @endif
                @if (! empty($log->meta['already_gone']))
                    <p class="mt-1 text-sm italic text-muted">Content was already gone.</p>
                @endif
            </x-card>
        @empty
            <p class="text-muted">Nothing logged yet.</p>
        @endforelse

        {{ $logs->links() }}
    </div>
</x-app-layout>