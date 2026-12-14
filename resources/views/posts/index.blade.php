@extends('layouts.app')

@section('title', 'Home')

@section('content')
<div class="mx-auto max-w-3xl space-y-4 px-4 py-8">
    <x-card>
        @forelse ($posts as $post)
            <div>
                <a href="{{ route('posts.show', $post->id) }}" class="font-display text-lg font-bold texta_ink hover:text-accent">
                    {{ $post->title }}
                </a>
                <p class="mt-1 text-sm text-muted">{{ $post->excerpt ?: Str::limit($post->body, 140) }}</p>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    @foreach ($post->tags as $tag)
                        <x-tag-pill :tag="$tag" />
                    @endforeach
                    <span class="ms-auto text-xs text-muted">
                        by {{ $post->user->name }}
                        · {{ $post->comments_count }} {{ Str::plural('comment', $post->comments_count) }}
                        · {{ $post->created_at->diffForHumans() }}
                    </span>
                </div>
            </div>

            @if (! $loop->last)
                <hr class="my-4 border-gray-200 dark:border-gray-700">
            @endif
        @empty
            <p class="text-muted">No posts yet.</p>
        @endforelse
    </x-card>

    {{ $posts->links() }}
</div>
@endsection