<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PruneOrphanPostCommentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_removes_comments_of_deleted_posts(): void
    {
        $post = Post::factory()->create();
        Comment::factory()->count(2)->for($post, 'commentable')->create();

        // delete through the query builder so the model hook can't clean up: this is the leak the prune is for
        DB::table('posts')->where('id', $post->id)->delete();
        $this->assertDatabaseCount('comments', 2);

        $this->artisan('qa:prune-orphans')->assertSuccessful();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_it_keeps_comments_of_existing_posts(): void
    {
        $live = Post::factory()->create();
        $gone = Post::factory()->create();
        Comment::factory()->count(2)->for($live, 'commentable')->create();
        Comment::factory()->for($gone, 'commentable')->create();

        DB::table('posts')->where('id', $gone->id)->delete();

        $this->artisan('qa:prune-orphans')->assertSuccessful();

        $this->assertDatabaseCount('comments', 2);
        $this->assertSame(2, $live->comments()->count());
    }

    public function test_dry_run_reports_post_orphans_without_deleting_them(): void
    {
        $post = Post::factory()->create();
        Comment::factory()->for($post, 'commentable')->create();
        DB::table('posts')->where('id', $post->id)->delete();

        $this->artisan('qa:prune-orphans', ['--dry-run' => true])
            ->expectsOutputToContain('comments of App\Models\Post: 1 orphan(s)')
            ->assertSuccessful();

        $this->assertDatabaseCount('comments', 1);
    }
}