<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostRequest;
use App\Http\Resources\PostResource;
use App\Services\PostSummarizer;
use App\Jobs\GenerateSummary;
use App\Exceptions\SummaryFailed;
use App\Models\Post;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Str;


class PostController extends Controller
{
    use AuthorizesRequests;
    public function index()
    {
        return PostResource::collection(Post::published()->with('user')->latest()->paginate(10));
    }

        public function feed()
    {
        return PostResource::collection(
            Post::published()
                ->with('user')
                ->orderByDesc('created_at')
                ->orderByDesc('id')      
                ->cursorPaginate(10)
        );
    }

    public function show(int $id)
    {
        return PostResource::make(Post::published()->with('user')->findOrFail($id));
    }

        public function store(StorePostRequest $request)
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $disk = config('filesystems.media_disk');

            $data['image'] = $request->file('image')->store('posts', $disk);
            $data['image_disk'] = $disk;
        }

        $data['user_id'] = $request->user()->id;   // never from client input
        $data['slug'] = Str::slug($data['title']).'-'.uniqid();

        $post = Post::create($data)->refresh()->load('user');        

        return PostResource::make($post)->response()->setStatusCode(201);
    }

    public function update(StorePostRequest $request, int $id)
    {
        $post = Post::findOrFail($id);          // not published() so owners can edit drafts
        $this->authorize('update', $post);

        $data = $request->validated();

        if ($request->hasFile('image')) {
            $disk = config('filesystems.media_disk');

            $data['image'] = $request->file('image')->store('posts', $disk);
            $data['image_disk'] = $disk;
        }

        $post->update($data);

        return PostResource::make($post->load('user'));
    }

    public function destroy(int $id)
    {
        $post = Post::findOrFail($id);
        $this->authorize('delete', $post);
        $post->delete();

        return response()->noContent();
    }

    public function summarize(int $id, PostSummarizer $summarizer)
    {
         $post = Post::published()->with('user')->findOrFail($id);
            $this->authorize('update', $post);

                if ($post->summary !== null) {
                    return PostResource::make($post);
                }

            GenerateSummary::dispatch($post->id);

            return response()->json(['message' => 'Summary is being generated.'], 202);
    }
}
