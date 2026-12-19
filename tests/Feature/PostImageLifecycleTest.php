<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostImageLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_replacing_post_image_deletes_old_image(): void
    {
        $disk = config('filesystems.media_disk');
    
        Storage::fake('public');
        Storage::fake($disk);

        $user = User::factory()->create();

        Storage::disk('public')->put('posts/old.jpg', 'old image');

        $post = Post::factory()->create([
            'user_id' => $user->id,
            'image' => 'posts/old.jpg',
            'image_disk' => 'public',
        ]);

        $this->actingAs($user)
            ->put(route('posts.update', $post->id), [
                'title' => $post->title,
                'body' => $post->body,
                'image' => UploadedFile::fake()->image('new.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $post->refresh();

        Storage::disk('public')->assertMissing('posts/old.jpg');
        $this->assertEquals($disk, $post->image_disk);

        Storage::disk($disk)->assertExists($post->image);        
    }

    public function test_deleting_post_removes_its_image(): void
    {
        $disk = config('filesystems.media_disk');

        Storage::fake('public');
        Storage::fake($disk);

        $user = User::factory()->create();

        Storage::disk('public')->put('posts/delete-me.jpg', 'image');

        $post = Post::factory()->create([
            'user_id' => $user->id,
            'image' => 'posts/delete-me.jpg',
            'image_disk' => 'public',
        ]);

        $this->actingAs($user)
            ->delete(route('posts.destroy', $post->id));

        Storage::disk('public')->assertMissing('posts/delete-me.jpg');
    }
}