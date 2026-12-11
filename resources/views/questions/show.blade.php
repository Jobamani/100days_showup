@extends('layouts.app')

@section('title', $question->title)

@section('content')
<div class="mx-auto max-w-3xl space-y-6 px-4 py-8">
    @if (session('status'))
        <div class="rounded-md border border-line bg-surface p-3 text-sm text-ink">{{ session('status') }}</div>
    @endif

    @error('comment')
        <div class="rounded-md border border-line bg-surface p-3 text-sm text-ink">{{ $message }}</div>
    @enderror

    @if ($question->isHidden())
        <p class="rounded border border-line px-3 py-2 text-sm text-muted">Hidden pending review. Only you and moderators can see this.</p>
    @endif

    <x-card>
        <div class="flex gap-4">
            <x-vote-box kind="question"
                        :score="(int) $question->score"
                        :mine="$myVotes->get('question:'.$question->id)"
                        :action="route('questions.vote', $question)"
                        :can-vote="auth()->check() && auth()->id() !== $question->user_id" />

            <div class="min-w-0 flex-1">
                <h1 class="font-display text-2xl font-bold text-ink">{{ $question->title }}</h1>
                <p class="mt-1 text-sm text-muted">
                    asked by <a href="{{ $question->user->profileUrl() }}" class="hover:text-accent">{{ $question->user->name }}</a> · {{ $question->created_at->diffForHumans() }}
                </p>
                @if (auth()->check() && auth()->id() !== $question->user_id)
                    <x-report-form :action="route('questions.report', $question)" />
                @endif

                <div class="markdown mt-4 text-ink">{{ \App\Support\Markdown::render($question->body) }}</div>

                @if ($question->tags->isNotEmpty())
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($question->tags as $tag)
                            <x-tag-pill :tag="$tag" :link="true" />
                        @endforeach
                    </div>
                @endif
                <x-comment-thread :comments="$question->comments" :action="route('questions.comments.store', $question)" />
            </div>
        </div>
    </x-card>

    <h2 class="font-display text-lg font-bold text-ink">
        {{ $question->answers->count() }} {{ Str::plural('Answer', $question->answers->count()) }}
    </h2>

       @foreach ($question->answers as $answer)
        @if (! $answer->canBeSeenBy(auth()->user()))
            <x-card><p class="italic text-muted">[hidden pending review]</p></x-card>
            @continue
        @endif
        @php($isAccepted = $question->accepted_answer_id === $answer->id)

        <x-card id="answer-{{ $answer->id }}"
            data-answer-id="{{ $answer->id }}"
            :data-accepted="$isAccepted ? '1' : null">
            <div class="flex gap-4">
                <x-vote-box kind="answer"
                            :score="(int) $answer->score"
                            :mine="$myVotes->get('answer:'.$answer->id)"
                            :action="route('answers.vote', $answer)"
                            :can-vote="auth()->check() && auth()->id() !== $answer->user_id" />

                <div class="min-w-0 flex-1">
                    @if ($isAccepted)
                        <p class="mb-2 text-sm font-semibold text-accent">✓ Accepted answer</p>
                    @endif

                    <div class="markdown text-ink">{{ \App\Support\Markdown::render($answer->body) }}</div>
                    <p class="mt-3 text-sm text-muted">
                        answered by <a href="{{ $answer->user->profileUrl() }}" class="hover:text-accent">{{ $answer->user->name }}</a> · {{ $answer->created_at->diffForHumans() }}
                    </p>
                    @if (auth()->check() && auth()->id() !== $answer->user_id)
                        <x-report-form :action="route('answers.report', $answer)" />
                    @endif

                    @auth
                        @if (auth()->id() === $question->user_id)
                            <form method="POST" action="{{ route('answers.accept', $answer) }}" data-accept-button class="mt-2">
                                @csrf
                                <button type="submit" class="text-sm text-muted hover:text-accent">
                                    {{ $isAccepted ? 'Unaccept' : 'Accept this answer' }}
                                </button>
                            </form>
                        @endif
                    @endauth
                    <x-comment-thread :comments="$answer->comments" :action="route('answers.comments.store', $answer)" />
                </div>
            </div>
        </x-card>
    @endforeach

    @auth
        <x-card>
            <form action="{{ route('questions.answers.store', $question) }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <x-input-label for="body" value="Your answer (Markdown supported)" />
                    <x-textarea id="body" name="body" rows="6" class="mt-1 block w-full">{{ old('body') }}</x-textarea>
                    <x-input-error :messages="$errors->get('body')" class="mt-2" />
                </div>
                <x-primary-button>Post answer</x-primary-button>
            </form>
        </x-card>
    @else
        <x-card>
            <p class="text-muted">
                <a href="{{ route('login') }}" class="text-accent underline">Log in</a> to answer this question.
            </p>
        </x-card>
    @endauth
</div>
@endsection