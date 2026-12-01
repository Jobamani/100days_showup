@props(['question'])

<x-card>
    <a href="{{ route('questions.show', [$question, $question->slug]) }}"
       class="font-display text-lg text-accent">{{ $question->title }}</a>
    <p class="mt-1 text-sm text-muted">
        {{ $question->user->name }} · {{ $question->answers_count }} answers · score {{ $question->score ?? 0 }}
    </p>
    <div class="mt-2 flex flex-wrap gap-1">
        @foreach ($question->tags as $tag)
            <x-tag-pill :tag="$tag" :link="true" />
        @endforeach
    </div>
</x-card>