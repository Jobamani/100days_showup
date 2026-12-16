
@extends('layouts.app')

@section('title', 'Ask a Question')

@section('content')
<div class="min-h-[calc(100vh-150px)] bg-page">
    <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">

        {{-- Page heading --}}
        <div class="mb-8">
            <a href="{{ route('dashboard') }}"
                class="inline-flex items-center gap-2 text-sm font-medium text-muted transition hover:text-accent">
                <svg class="h-4 w-4" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Back to dashboard
            </a>

            <div class="mt-5">
                <p class="text-sm font-semibold uppercase tracking-widest text-accent">
                    Community knowledge starts here
                </p>

                <h1 class="mt-2 font-display text-3xl font-bold text-ink sm:text-4xl">
                    Ask a Question
                </h1>

                <p class="mt-3 max-w-2xl text-sm leading-6 text-muted sm:text-base">
                    Have a problem or something you're curious about?
                    Share the details and let the InkNest community help you.
                </p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">

            {{-- Question form --}}
            <div class="lg:col-span-2">
                <div class="rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-7">

                    <div class="mb-6 border-b border-line pb-5">
                        <h2 class="font-display text-xl font-semibold text-ink">
                            Your question
                        </h2>

                        <p class="mt-1 text-sm text-muted">
                            Include enough information so others can understand your problem.
                        </p>
                    </div>

                    <form action="{{ route('questions.store') }}"
                        method="POST" class="space-y-6">
                        @csrf

                        {{-- Title --}}
                        <div>
                            <x-input-label for="title" value="Question title" />

                            <p class="mt-1 text-xs text-muted">
                                Be specific and imagine you're asking another developer.
                            </p>

                            <x-text-input
                                id="title"
                                name="title"
                                type="text"
                                class="mt-2 block w-full"
                                :value="old('title')"
                                placeholder="e.g. How does Laravel handle database transactions?"
                                required
                            />

                            <x-input-error :messages="$errors->get('title')" class="mt-2" />
                        </div>

                        {{-- Details --}}
                        <div>
                            <x-input-label for="body" value="Question details" />

                            <p class="mt-1 text-xs text-muted">
                                Explain what you tried, what happened and what you expected.
                            </p>

                            <x-textarea
                                id="body"
                                name="body"
                                rows="12"
                                class="mt-2 block w-full resize-y"
                                placeholder="Describe your question here...

You can use Markdown to format your content."
                                required
                            >{{ old('body') }}</x-textarea>

                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs text-muted">
                                    Markdown supported
                                </span>

                                <span class="text-xs text-muted">
                                    Use code blocks for code snippets.
                                </span>
                            </div>

                            <x-input-error :messages="$errors->get('body')" class="mt-2" />
                        </div>

                        {{-- Tags --}}
                        <div>
                            <x-input-label for="tags" value="Topics / Tags" />

                            <p class="mt-1 text-xs text-muted">
                                Add 1 to 5 relevant tags, separated by commas.
                            </p>

                            <x-text-input
                                id="tags"
                                name="tags"
                                type="text"
                                class="mt-2 block w-full"
                                :value="old('tags')"
                                placeholder="laravel, php, mysql"
                            />

                            <x-input-error :messages="$errors->get('tags')" class="mt-2" />
                        </div>

                        {{-- Actions --}}
                        <div class="flex flex-col-reverse gap-3 border-t border-line pt-5 sm:flex-row sm:items-center sm:justify-between">
                            <a href="{{ route('dashboard') }}"
                                class="inline-flex justify-center rounded-lg border border-line px-5 py-2.5 text-sm font-semibold text-muted transition hover:bg-page hover:text-ink">
                                Cancel
                            </a>

                            <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-accent-fill px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-2 focus:ring-offset-surface">
                                Post question

                                <svg class="h-4 w-4" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        stroke-width="2" d="M5 12h14m-7-7l7 7-7 7" />
                                </svg>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Writing guidance --}}
            <aside class="space-y-5">

                <div class="rounded-2xl border border-line bg-surface p-5">
                    <div class="flex items-center gap-2">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-accent/10 text-accent">
                            <svg class="h-5 w-5" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="1.8"
                                    d="M12 18h.01M12 14a4 4 0 10-4-4m4 4v-1" />
                                <circle cx="12" cy="12" r="9" stroke-width="1.8" />
                            </svg>
                        </div>

                        <h3 class="font-display font-semibold text-ink">
                            Writing a good question
                        </h3>
                    </div>

                    <ul class="mt-5 space-y-4 text-sm text-muted">
                        <li class="flex gap-3">
                            <span class="font-bold text-accent">01</span>
                            <span>
                                <strong class="text-ink">Choose a clear title.</strong>
                                Make it easy to understand what you're asking.
                            </span>
                        </li>

                        <li class="flex gap-3">
                            <span class="font-bold text-accent">02</span>
                            <span>
                                <strong class="text-ink">Explain the context.</strong>
                                Include the problem and what you've already tried.
                            </span>
                        </li>

                        <li class="flex gap-3">
                            <span class="font-bold text-accent">03</span>
                            <span>
                                <strong class="text-ink">Use relevant tags.</strong>
                                Help the right people discover your question.
                            </span>
                        </li>
                    </ul>
                </div>

                <div class="rounded-2xl border border-accent/20 bg-accent/5 p-5">
                    <h3 class="font-display font-semibold text-ink">
                        Markdown supported
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-muted">
                        You can format your question using Markdown.
                    </p>

                    <div class="mt-4 space-y-2 text-xs text-muted">
                        <div class="rounded-md bg-surface p-2">
                            <code class="text-accent">**Bold text**</code>
                            <span class="ms-2">Bold</span>
                        </div>

                        <div class="rounded-md bg-surface p-2">
                            <code class="text-accent">`code`</code>
                            <span class="ms-2">Inline code</span>
                        </div>

                        <div class="rounded-md bg-surface p-2">
                            <code class="text-accent">## Heading</code>
                            <span class="ms-2">Heading</span>
                        </div>
                    </div>
                </div>

            </aside>
        </div>
    </div>
</div>
@endsection
