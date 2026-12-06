<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostCommentCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_post_removes_its_comments(): void
    {
        $post = Post::factory()->create();
        Comment::factory()->count(3)->for($post, 'commentable')->create();
        
        $post->delete();

        $this->assertDatabaseCount('comments', 0);
    }
}