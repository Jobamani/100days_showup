@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-3xl">
        <form method="GET" action="{{ route('search') }}" role="search" class="mb-6 flex gap-2">
            <input type="search" name="q" value="{{ $term }}" maxlength="100" required
                   placeholder="Search questions"
                   class="w-full rounded border border-line bg-surface px-3 py-2 text-ink">
            <x-primary-button>Search</x-primary-button>
        </form>

        <x-input-error :messages="$errors->get('q')" class="mb-4" />

        @if ($questions === null)
            <p class="text-muted">Type at least 3 characters to search questions.</p>
        @elseif ($questions->isEmpty())
            <p class="text-muted">No questions found for "{{ $term }}".</p>
        @else
            <p class="mb-4 text-sm text-muted">{{ $questions->total() }} result(s) for "{{ $term }}"</p>

            <div class="space-y-3">
                @foreach ($questions as $question)
                    <x-question-row :question="$question" />
                @endforeach
            </div>

            <div class="mt-6">{{ $questions->links() }}</div>
        @endif
    </div>
@endsection