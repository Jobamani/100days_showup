<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Comment;
use App\Models\Question;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PruneOrphansTest extends TestCase
{
    use RefreshDatabase;

    private function vote(string $type, int $id): void
    {
        Vote::forceCreate([
            'user_id' => User::factory()->create()->id,
            'votable_type' => $type, 'votable_id' => $id, 'value' => 1,
        ]);
    }

    public function test_it_removes_votes_and_comments_of_deleted_questions_and_answers(): void
    {
        $question = Question::factory()->create();
        $answer = Answer::factory()->for($question)->create();
        $this->vote('question', $question->id);
        $this->vote('answer', $answer->id);
        Comment::factory()->for($question, 'commentable')->create();
        Comment::factory()->for($answer, 'commentable')->create();

        // bypasses model events; the database cascade removes the answer
        DB::table('questions')->where('id', $question->id)->delete();

        $this->artisan('qa:prune-orphans')->assertSuccessful();

        $this->assertDatabaseCount('votes', 0);
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_it_leaves_live_rows_and_post_comments_alone(): void
    {
        $question = Question::factory()->create();
        $answer = Answer::factory()->for($question)->create();
        $this->vote('question', $question->id);
        $this->vote('answer', $answer->id);
        Comment::factory()->for($question, 'commentable')->create();
        Comment::factory()->create(); // a Post comment

        $this->artisan('qa:prune-orphans')->assertSuccessful();

        $this->assertDatabaseCount('votes', 2);
        $this->assertDatabaseCount('comments', 2);
    }

    public function test_dry_run_reports_but_deletes_nothing(): void
    {
        $question = Question::factory()->create();
        $this->vote('question', $question->id);
        DB::table('questions')->where('id', $question->id)->delete();

        $this->artisan('qa:prune-orphans --dry-run')->assertSuccessful();

        $this->assertDatabaseCount('votes', 1);
    }

    public function test_a_second_run_finds_nothing(): void
    {
        $question = Question::factory()->create();
        $this->vote('question', $question->id);
        DB::table('questions')->where('id', $question->id)->delete();

        $this->artisan('qa:prune-orphans')->assertSuccessful();
        $this->artisan('qa:prune-orphans')->expectsOutputToContain('0 orphan')->assertSuccessful();
    }

    public function test_the_command_is_scheduled(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('qa:prune-orphans');
    }
}