@props(['question'])

<x-card>
    <a href="{{ route('questions.show', [$question, $question->slug]) }}"
       class="font-display text-lg text-accent">{{ $question->title }}</a>
    <p class="mt-1 text-sm text-muted">
        <a href="{{ $question->user->profileUrl() }}" class="hover:text-accent">{{ $question->user->name }}</a> · {{ $question->answers_count }} answers · score {{ $question->score ?? 0 }}
    </p>
    <div class="mt-2 flex flex-wrap gap-1">
        @foreach ($question->tags as $tag)
            <x-tag-pill :tag="$tag" :link="true" />
        @endforeach
    </div>
    @if (($rep = $question->user?->reputation) !== null)
        <span class="text-muted" data-reputation="{{ $rep }}" title="Reputation">· {{ number_format($rep) }}</span>
    @endif
</x-card>