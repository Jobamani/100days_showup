<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePostRequest;
use App\Models\Post;
use App\Models\Tag;
use App\Support\FeedCache;
use App\Support\TagParser;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

class PostController extends Controller
{
    use AuthorizesRequests;

    public function index()
    {
        $page = max(1, (int) request('page', 1));

        return view('posts.index', ['posts' => FeedCache::page($page)]);
    }

    public function create()
    {
        return view('posts.create');
    }

    public function store(StorePostRequest $request)
    {
        $validated = $request->validated();
        if ($request->hasFile('image')) {
            $disk = config('filesystems.media_disk');

            $path = $request->file('image')->store('posts', $disk);

            $validated['image'] = $path;
            $validated['image_disk'] = $disk;
        }

        $validated['user_id'] = auth()->id(); // hardcoded until auth exists, Week 5
        $validated['slug'] = Str::slug($validated['title']).'-'.uniqid();

        // return view('posts.preview', ['data' => $validated]);
        $post = Post::create($validated);
        // session(['last_post' => $validated]);

        $tagNames = TagParser::parse($validated['tags'] ?? null);

        if ($tagNames) {
            $tagIds = [];

            foreach ($tagNames as $name) {
                $tag = Tag::firstOrCreate(
                    ['slug' => Str::slug($name)],
                    ['name' => $name]
                );

                $tagIds[] = $tag->id;
            }

            $post->tags()->attach($tagIds);
        }

        return redirect()->route('posts.show', $post->id)
            ->with('success', 'Post created successfully!');

    }

    public function show($id)
    {
        $post = Post::with('comments.user')->findOrFail($id);

        abort_unless($post->published || auth()->id() === $post->user_id, 404);

        Cookie::queue('last_post', $post->id, 60 * 24 * 30);

        return view('posts.show', ['post' => $post]);
    }

    public function edit($id)
    {
        $post = Post::findOrFail($id);
        $this->authorize('update', $post);

        return view('posts.edit', ['post' => $post]);
    }

    public function update(StorePostRequest $request, $id)
    {
        $post = Post::findOrFail($id);

        $this->authorize('update', $post);

        $validated = $request->validated();

        $tagNames = TagParser::parse($validated['tags'] ?? null);

        unset($validated['tags']);

        if ($request->hasFile('image')) {
            $disk = config('filesystems.media_disk');

            $path = $request->file('image')->store('posts', $disk);

            $validated['image'] = $path;
            $validated['image_disk'] = $disk;
        }

        $post->update($validated);

        $tagIds = [];

        foreach ($tagNames as $name) {
            $tag = Tag::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            );

            $tagIds[] = $tag->id;
        }

        $post->tags()->sync($tagIds);

        return redirect()
            ->route('posts.show', $post->id)
            ->with('success', 'Post updated successfully');
    }

    public function storeComment(Request $request, $id)
    {
        $post = Post::findOrFail($id);

        // Apply the same visibility rule as the show method.
        abort_unless(
            $post->published || auth()->id() === $post->user_id,
            404
        );

        $request->validate([
            'body' => 'required|min:3',
        ]);

        $post->comments()->create([
            'user_id' => auth()->id(),
            'body' => $request->input('body'),
        ]);

        return back()->with('success', 'comment added!');
    }

    public function destroy($id)
    {
        $post = Post::findOrFail($id);
        $this->authorize('delete', $post);
        $post->delete();

        return redirect()->route('posts.create')
            ->with('success', 'Post deleted.');
    }
}
