@extends('layouts.app')

@section('title', 'Edit Post')

@section('content')
<div class="mx-auto max-w-2xl px-4 py-8">
    <x-card>
        <h1 class="font-display text-2xl font-bold text-ink">Edit Post</h1>

        @if ($errors->any())
            <div class="mt-4 rounded-md border border-red-300 bg-red-50 p-3 text-sm text-red-700 dark:border-red-800 dark:bg-red-950 dark:text-red-300">
                <ul class="list-disc ps-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('posts.update', $post->id) }}"
              method="POST"
              enctype="multipart/form-data"
              class="mt-6 space-y-5">

            @csrf
            @method('PUT')

            <div>
                <x-input-label for="title" value="Title" />
                <x-text-input
                    id="title"
                    name="title"
                    type="text"
                    class="mt-1 block w-full"
                    :value="old('title', $post->title)"
                />
                <x-input-error :messages="$errors->get('title')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="body" value="Body" />
                <x-textarea
                    id="body"
                    name="body"
                    rows="8"
                    class="mt-1 block w-full"
                >{{ old('body', $post->body) }}</x-textarea>
                <x-input-error :messages="$errors->get('body')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="image" value="Featured Image" />
                <input
                    id="image"
                    name="image"
                    type="file"
                    accept="image/jpeg,image/png,image/jpg,image/gif"
                    class="mt-1 block w-full text-sm text-muted file:mr-3 file:rounded-md file:border-0 file:bg-page file:px-3 file:py-2 file:text-ink"
                />
                <x-input-error :messages="$errors->get('image')" class="mt-2" />
                <p class="mt-1 text-xs text-muted">
                    Leave empty to keep the existing image.
                </p>
            </div>

            <div>
                <x-input-label for="tags" value="Tags" />
                <x-text-input
                    id="tags"
                    name="tags"
                    type="text"
                    class="mt-1 block w-full"
                    :value="old('tags', $post->tags->pluck('name')->implode(', '))"
                    placeholder="laravel, php, tutorial"
                />
                <x-input-error :messages="$errors->get('tags')" class="mt-2" />
            </div>

            <x-primary-button>Update Post</x-primary-button>
        </form>
    </x-card>
</div>
@endsection