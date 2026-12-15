@extends('layouts.app')

@section('title', 'Discover stories')

@section('content')

@php
    // Use the posts already loaded by FeedCache.
    $pagePosts = $posts->getCollection();

    $featuredPost = $pagePosts->first();
    $latestPosts = $pagePosts->skip(1);

    // Build sidebar topics from tags already eager-loaded with these posts.
    $sidebarTags = $pagePosts
        ->flatMap(fn ($post) => $post->tags)
        ->unique('id')
        ->take(8);

    $totalPosts = $posts->total();
@endphp

<div class="min-h-[calc(100vh-150px)] bg-page">

    {{-- HERO --}}
    <section class="border-b border-line bg-surface">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
            <div class="max-w-3xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-accent/20 bg-accent/5 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-accent">
                    <span class="h-2 w-2 rounded-full bg-accent-fill"></span>
                    Welcome to InkNest
                </span>

                <h1 class="mt-5 font-display text-4xl font-bold tracking-tight text-ink sm:text-5xl lg:text-6xl">
                    Ideas deserve a
                    <span class="text-accent">place to grow.</span>
                </h1>

                <p class="mt-5 max-w-2xl text-base leading-7 text-muted sm:text-lg">
                    Discover useful ideas, share what you learn, and connect
                    with people who love exploring technology and creativity.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    @auth
                        <a href="{{ route('posts.create') }}"
                           class="inline-flex items-center rounded-lg bg-accent-fill px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover">
                            Write a story
                            <span class="ms-2" aria-hidden="true">→</span>
                        </a>

                        <a href="{{ route('questions.create') }}"
                           class="inline-flex items-center rounded-lg border border-line bg-page px-5 py-3 text-sm font-semibold text-ink transition hover:border-accent hover:text-accent">
                            Ask a question
                        </a>
                    @else
                        <a href="{{ route('register') }}"
                           class="inline-flex items-center rounded-lg bg-accent-fill px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover">
                            Join the community
                            <span class="ms-2" aria-hidden="true">→</span>
                        </a>

                        <a href="{{ route('login') }}"
                           class="inline-flex items-center rounded-lg border border-line bg-page px-5 py-3 text-sm font-semibold text-ink transition hover:border-accent hover:text-accent">
                            Sign in
                        </a>
                    @endauth
                </div>
            </div>

            <div class="mt-10 grid max-w-2xl grid-cols-2 gap-3 sm:grid-cols-3">
                <div class="rounded-xl border border-line bg-page p-4">
                    <p class="font-display text-2xl font-bold text-ink">
                        {{ $totalPosts }}
                    </p>
                    <p class="mt-1 text-xs text-muted">Published stories</p>
                </div>

                <div class="rounded-xl border border-line bg-page p-4">
                    <p class="font-display text-2xl font-bold text-ink">
                        {{ $sidebarTags->count() }}
                    </p>
                    <p class="mt-1 text-xs text-muted">Topics on this page</p>
                </div>

                <div class="col-span-2 rounded-xl border border-line bg-page p-4 sm:col-span-1">
                    <p class="font-display text-2xl font-bold text-ink">
                        Community
                    </p>
                    <p class="mt-1 text-xs text-muted">Learn and share together</p>
                </div>
            </div>
        </div>
    </section>

    {{-- MAIN CONTENT + SIDEBAR --}}
    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-8 px-4 py-10 sm:px-6 lg:grid-cols-12 lg:px-8">

        {{-- LEFT: STORIES --}}
        <main class="min-w-0 lg:col-span-8">

            <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-accent">
                        The InkNest journal
                    </p>
                    <h2 class="mt-1 font-display text-2xl font-bold text-ink sm:text-3xl">
                        Explore stories
                    </h2>
                    <p class="mt-1 text-sm text-muted">
                        Fresh ideas and knowledge from the community.
                    </p>
                </div>

                @auth
                    <a href="{{ route('posts.create') }}"
                       class="text-sm font-semibold text-accent hover:underline">
                        + Create post
                    </a>
                @endauth
            </div>

            @if ($featuredPost)
                {{-- FEATURED STORY --}}
                <article class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm">
                    <div class="border-b border-line bg-accent/5 px-5 py-3">
                        <span class="text-xs font-bold uppercase tracking-widest text-accent">
                            Featured story
                        </span>
                    </div>

                    <div class="p-5 sm:p-7">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
                            <span>{{ $featuredPost->created_at->diffForHumans() }}</span>
                            <span>·</span>
                            <span>{{ $featuredPost->comments_count }}
                                {{ Str::plural('comment', $featuredPost->comments_count) }}</span>
                        </div>

                        <h3 class="mt-3 font-display text-2xl font-bold leading-tight text-ink sm:text-3xl">
                            <a href="{{ route('posts.show', $featuredPost->id) }}"
                               class="transition hover:text-accent">
                                {{ $featuredPost->title }}
                            </a>
                        </h3>

                        <p class="mt-3 max-w-2xl text-sm leading-7 text-muted sm:text-base">
                            {{ $featuredPost->excerpt ?: Str::limit($featuredPost->body, 220) }}
                        </p>

                        @if ($featuredPost->tags->isNotEmpty())
                            <div class="mt-5 flex flex-wrap gap-2">
                                @foreach ($featuredPost->tags as $tag)
                                    <x-tag-pill :tag="$tag" />
                                @endforeach
                            </div>
                        @endif

                        <div class="mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-line pt-4">
                            <div>
                                <p class="text-xs text-muted">Written by</p>
                                <p class="mt-1 text-sm font-semibold text-ink">
                                    {{ $featuredPost->user->name }}
                                </p>
                            </div>

                            <a href="{{ route('posts.show', $featuredPost->id) }}"
                               class="inline-flex items-center gap-2 text-sm font-semibold text-accent hover:underline">
                                Read story
                                <span aria-hidden="true">→</span>
                            </a>
                        </div>
                    </div>
                </article>
            @endif

            {{-- LATEST STORIES --}}
            <div class="mb-5 mt-10 flex items-center justify-between">
                <h3 class="font-display text-xl font-bold text-ink">
                    Latest stories
                </h3>
                <span class="text-xs text-muted">
                    {{ $posts->count() }} on this page
                </span>
            </div>

            <div class="space-y-4">
                @forelse ($latestPosts as $post)
                    <article class="rounded-xl border border-line bg-surface p-5 transition hover:border-accent/40 hover:shadow-sm sm:p-6">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
                            <span>{{ $post->created_at->diffForHumans() }}</span>
                            <span>·</span>
                            <span>{{ $post->comments_count }}
                                {{ Str::plural('comment', $post->comments_count) }}</span>
                        </div>

                        <h3 class="mt-2 font-display text-lg font-bold leading-snug text-ink sm:text-xl">
                            <a href="{{ route('posts.show', $post->id) }}"
                               class="transition hover:text-accent">
                                {{ $post->title }}
                            </a>
                        </h3>

                        <p class="mt-2 text-sm leading-6 text-muted">
                            {{ $post->excerpt ?: Str::limit($post->body, 160) }}
                        </p>

                        <div class="mt-4 flex flex-wrap items-center gap-2">
                            @foreach ($post->tags as $tag)
                                <x-tag-pill :tag="$tag" />
                            @endforeach

                            <span class="ms-auto text-xs font-medium text-muted">
                                By {{ $post->user->name }}
                            </span>
                        </div>
                    </article>
                @empty
                    @if (! $featuredPost)
                        <div class="rounded-xl border border-dashed border-line bg-surface px-6 py-12 text-center">
                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-accent/10 text-accent">
                                <span class="text-2xl">✍</span>
                            </div>
                            <h3 class="mt-4 font-display text-lg font-bold text-ink">
                                Your reading journey starts here
                            </h3>
                            <p class="mt-2 text-sm text-muted">
                                There are no published stories yet. Be the first to share an idea.
                            </p>
                            @auth
                                <a href="{{ route('posts.create') }}"
                                   class="mt-5 inline-flex rounded-lg bg-accent-fill px-4 py-2 text-sm font-semibold text-white hover:bg-accent-hover">
                                    Write the first story
                                </a>
                            @endauth
                        </div>
                    @endif
                @endforelse
            </div>

            {{-- EXISTING PAGINATION --}}
            <div class="mt-8">
                {{ $posts->links() }}
            </div>
        </main>

        {{-- RIGHT: SIDEBAR --}}
        <aside class="space-y-6 lg:col-span-4">

            {{-- ABOUT INKNEST --}}
            <section class="rounded-2xl border border-line bg-surface p-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-accent/10 text-xl text-accent">
                        ✦
                    </div>
                    <div>
                        <h3 class="font-display text-lg font-bold text-ink">
                            About InkNest
                        </h3>
                        <p class="text-xs text-muted">A home for ideas</p>
                    </div>
                </div>

                <p class="mt-4 text-sm leading-6 text-muted">
                    InkNest is a place to publish stories, exchange knowledge,
                    ask questions, and learn from a growing community.
                </p>
            </section>

            {{-- EXPLORE TOPICS --}}
            <section class="rounded-2xl border border-line bg-surface p-5">
                <div class="flex items-center justify-between">
                    <h3 class="font-display text-lg font-bold text-ink">
                        Explore topics
                    </h3>
                    <span class="text-xs text-muted">From these stories</span>
                </div>

                @if ($sidebarTags->isNotEmpty())
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($sidebarTags as $tag)
                            <a href="{{ route('tags.show', $tag) }}"
                               class="rounded-full border border-line bg-page px-3 py-1.5 text-xs font-medium text-muted transition hover:border-accent hover:text-accent">
                                #{{ $tag->name }}
                            </a>
                        @endforeach
                    </div>
                @else
                    <p class="mt-3 text-sm text-muted">
                        Topics will appear here as stories are published.
                    </p>
                @endif
            </section>

            {{-- COMMUNITY --}}
            <section class="rounded-2xl border border-accent/20 bg-accent/5 p-5">
                <span class="text-xs font-bold uppercase tracking-widest text-accent">
                    Join the conversation
                </span>

                <h3 class="mt-2 font-display text-xl font-bold text-ink">
                    Have a question?
                </h3>

                <p class="mt-2 text-sm leading-6 text-muted">
                    Get help, share solutions, and learn from other members.
                </p>

                @auth
                    <a href="{{ route('questions.create') }}"
                       class="mt-5 inline-flex w-full items-center justify-center rounded-lg bg-accent-fill px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-accent-hover">
                        Ask the community
                    </a>
                @else
                    <a href="{{ route('register') }}"
                       class="mt-5 inline-flex w-full items-center justify-center rounded-lg bg-accent-fill px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-accent-hover">
                        Join InkNest
                    </a>
                @endauth
            </section>

            {{-- ACCOUNT LINKS --}}
            @guest
                <section class="rounded-2xl border border-line bg-surface p-5">
                    <h3 class="font-display font-bold text-ink">
                        Get more from InkNest
                    </h3>
                    <p class="mt-2 text-sm text-muted">
                        Create an account to publish stories and participate in discussions.
                    </p>
                    <div class="mt-4 flex gap-3">
                        <a href="{{ route('login') }}"
                           class="flex-1 rounded-lg border border-line px-3 py-2 text-center text-sm font-semibold text-ink hover:border-accent hover:text-accent">
                            Log in
                        </a>
                        <a href="{{ route('register') }}"
                           class="flex-1 rounded-lg bg-accent-fill px-3 py-2 text-center text-sm font-semibold text-white hover:bg-accent-hover">
                            Register
                        </a>
                    </div>
                </section>
            @endguest

        </aside>
    </div>
</div>
@endsection
