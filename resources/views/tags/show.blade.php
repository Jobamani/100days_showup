@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-3xl">
        <h1 class="font-display text-2xl text-ink">Questions tagged "{{ $tag->name }}"</h1>

        <div class="my-4 flex items-center justify-between gap-4">
            <nav class="flex gap-3 text-sm">
                @foreach (['newest' => 'Newest', 'votes' => 'Most votes'] as $key => $label)
                    <a href="{{ route('tags.show', array_filter(['tag' => $tag->slug, 'sort' => $key, 'q' => $term])) }}"
                       class="{{ $sort === $key ? 'text-accent font-medium' : 'text-muted' }}">{{ $label }}</a>
                @endforeach
            </nav>

            <form method="GET" action="{{ route('tags.show', ['tag' => $tag->slug]) }}" class="flex gap-2">
                <input type="hidden" name="sort" value="{{ $sort }}">
                <input type="search" name="q" value="{{ $term }}" maxlength="100"
                       placeholder="Search in this tag"
                       class="rounded border border-line bg-surface px-3 py-1.5 text-ink">
                <x-primary-button>Search</x-primary-button>
            </form>
        </div>

        <x-input-error :messages="$errors->get('q')" class="mb-4" />

        @if ($questions->isEmpty())
            <p class="text-muted">No questions{{ $term !== '' ? ' match "'.$term.'" in this tag' : ' with this tag yet' }}.</p>
        @else
            <div class="space-y-3">
                @foreach ($questions as $question)
                    <x-question-row :question="$question" />
                @endforeach
            </div>
            <div class="mt-6">{{ $questions->links() }}</div>
        @endif
    </div>
@endsection