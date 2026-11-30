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
                    <x-card>
                        <a href="{{ route('questions.show', [$question, $question->slug]) }}"
                           class="font-display text-lg text-accent">{{ $question->title }}</a>
                        <p class="mt-1 text-sm text-muted">
                            {{ $question->user->name }} · {{ $question->answers_count }} answers · score {{ $question->score ?? 0 }}
                        </p>
                        <div class="mt-2 flex flex-wrap gap-1">
                            @foreach ($question->tags as $tag)
                                <x-tag-pill :tag="$tag" />
                            @endforeach
                        </div>
                    </x-card>
                @endforeach
            </div>

            <div class="mt-6">{{ $questions->links() }}</div>
        @endif
    </div>
@endsection