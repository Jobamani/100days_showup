@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-3xl space-y-8">
        <header class="flex items-start gap-4">
            @php
                $disk = $user->avatar_disk ?? 'public';
                $storage = \Illuminate\Support\Facades\Storage::disk($disk);

                $avatarUrl = $disk === 'public'
                    ? $storage->url($user->avatar)
                    : $storage->temporaryUrl($user->avatar, now()->addMinutes(10));
            @endphp

            <img src="{{ $avatarUrl }}"
                alt=""
                class="h-16 w-16 rounded-full object-cover">
            <div>
                <h1 class="font-display text-2xl text-ink"><a href="{{ $user->profileUrl() }}" class="hover:text-accent">{{ $user->name }}</a></h1>
                <p class="text-sm text-muted">Member since {{ $user->created_at->format('M Y') }}</p>
                @if ($user->bio)
                    <p class="mt-2 whitespace-pre-line text-ink">{{ $user->bio }}</p>
                @endif
            </div>
        </header>

        <div class="grid grid-cols-2 gap-3 text-center sm:grid-cols-4">
             @foreach (['questions' => 'Questions', 'answers' => 'Answers', 'accepted' => 'Accepted', 'reputation' => 'Reputation'] as $key => $label)
                <x-card>
                    <p class="font-display text-2xl text-ink" data-stat="{{ $key }}">{{ $stats[$key] }}</p>
                    <p class="text-xs text-muted">{{ $label }}</p>
                </x-card>
            @endforeach
        </div>

        <section>
            <h2 class="mb-3 font-display text-xl text-ink">Questions</h2>
            <div class="space-y-3">
                @forelse ($questions as $question)
                    <x-question-row :question="$question" />
                @empty
                    <p class="text-muted">No questions yet.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $questions->links() }}</div>
        </section>

        <section>
            <h2 class="mb-3 font-display text-xl text-ink">Answers</h2>
            <div class="space-y-3">
                @forelse ($answers as $answer)
                    <x-card>
                        <a href="{{ route('questions.show', [$answer->question, $answer->question->slug]) }}"
                           class="font-display text-accent">{{ $answer->question->title }}</a>
                        <p class="mt-1 text-sm text-muted">
                            score {{ $answer->score ?? 0 }}
                            @if ($answer->question->accepted_answer_id === $answer->id) · accepted @endif
                            · {{ $answer->created_at->diffForHumans() }}
                        </p>
                        <p class="mt-1 text-sm text-ink">{{ \Illuminate\Support\Str::limit($answer->body, 160) }}</p>
                    </x-card>
                @empty
                    <p class="text-muted">No answers yet.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $answers->links() }}</div>
        </section>
    </div>
@endsection