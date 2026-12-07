@props(['action'])

@auth
    <details class="inline text-sm">
        <summary class="inline cursor-pointer text-muted hover:text-accent">report</summary>
        <form method="POST" action="{{ $action }}" class="mt-2 space-y-2 rounded-lg border border-line bg-surface p-3">
            @csrf
            <select name="reason" required class="block w-full rounded-md border-line bg-surface text-ink">
                @foreach (\App\Enums\ReportReason::cases() as $reason)
                    <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
                @endforeach
            </select>
            <x-textarea name="details" rows="2" maxlength="500" class="block w-full" placeholder="Details (required for “Something else”)"></x-textarea>
            <x-primary-button>Send report</x-primary-button>
        </form>
    </details>
@endauth