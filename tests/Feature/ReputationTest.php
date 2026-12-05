<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use App\Support\Reputation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReputationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // pin the documented rules so a config tweak can't silently change what these tests mean
        config(['reputation' => [
            'question_upvote' => 5,
            'answer_upvote' => 10,
            'downvote' => -2,
            'accepted_answer' => 15,
        ]]);
    }

    /** Inserts a vote directly, bypassing the controller's own-post guard. */
    private function vote(User $voter, Question|Answer $votable, int $value): void
    {
        $votable->votes()->forceCreate(['user_id' => $voter->id, 'value' => $value]);
    }

    private function accept(Question $question, Answer $answer): void
    {
        $question->forceFill(['accepted_answer_id' => $answer->id])->save();
    }

    public function test_a_new_user_has_zero_reputation(): void
    {
        $this->assertSame(0, Reputation::for(User::factory()->create()));
    }

    public function test_upvotes_on_questions_and_answers_earn_points(): void
    {
        $asker = User::factory()->create();
        $answerer = User::factory()->create();
        $question = Question::factory()->for($asker)->create();
        $answer = Answer::factory()->for($question)->for($answerer)->create();

        foreach (User::factory()->count(2)->create() as $voter) {
            $this->vote($voter, $question, 1);
        }
        foreach (User::factory()->count(3)->create() as $voter) {
            $this->vote($voter, $answer, 1);
        }

        $this->assertSame(10, Reputation::for($asker));    // 2 x 5
        $this->assertSame(30, Reputation::for($answerer)); // 3 x 10
    }

    public function test_downvotes_subtract_points(): void
    {
        $answerer = User::factory()->create();
        $question = Question::factory()->create();
        $answer = Answer::factory()->for($question)->for($answerer)->create();
        [$v1, $v2, $v3] = User::factory()->count(3)->create()->all();

        $this->vote($v1, $answer, 1);
        $this->vote($v2, $answer, -1);
        $this->vote($v3, $answer, -1);

        $this->assertSame(6, Reputation::for($answerer)); // 10 - 2 - 2
    }

    public function test_an_accepted_answer_earns_points(): void
    {
        $asker = User::factory()->create();
        $answerer = User::factory()->create();
        $question = Question::factory()->for($asker)->create();
        $answer = Answer::factory()->for($question)->for($answerer)->create();

        $this->accept($question, $answer);

        $this->assertSame(15, Reputation::for($answerer));
        $this->assertSame(0, Reputation::for($asker));
    }

    public function test_accepting_your_own_answer_earns_nothing(): void
    {
        $asker = User::factory()->create();
        $question = Question::factory()->for($asker)->create();
        $answer = Answer::factory()->for($question)->for($asker)->create();

        $this->accept($question, $answer);

        $this->assertSame(0, Reputation::for($asker));
    }

    public function test_self_votes_never_count_even_if_they_reach_the_database(): void
    {
        $owner = User::factory()->create();
        $question = Question::factory()->for($owner)->create();
        $answer = Answer::factory()->for($question)->for($owner)->create();

        $this->vote($owner, $question, 1);
        $this->vote($owner, $answer, 1);

        $this->assertSame(0, Reputation::for($owner));
    }

    public function test_reputation_never_goes_below_zero(): void
    {
        $owner = User::factory()->create();
        $question = Question::factory()->for($owner)->create();

        foreach (User::factory()->count(3)->create() as $voter) {
            $this->vote($voter, $question, -1);
        }

        $this->assertSame(0, Reputation::for($owner));
        $this->assertSame(0, User::withReputation()->find($owner->id)->reputation);
    }

    public function test_deleting_a_question_removes_its_points_immediately(): void
    {
        $owner = User::factory()->create();
        $question = Question::factory()->for($owner)->create();

        foreach (User::factory()->count(2)->create() as $voter) {
            $this->vote($voter, $question, 1);
        }
        $this->assertSame(10, Reputation::for($owner));

        $question->delete();

        $this->assertSame(0, Reputation::for($owner));
    }

    public function test_the_scope_gives_each_user_their_own_number_in_one_query(): void
    {
        [$a, $b, $c] = User::factory()->count(3)->create()->all();
        [$v1, $v2] = User::factory()->count(2)->create()->all();

        $question = Question::factory()->for($a)->create();
        $this->vote($v1, $question, 1);
        $this->vote($v2, $question, 1);                                    // a: 10

        $answer = Answer::factory()->for($question)->for($b)->create();
        $this->vote($v1, $answer, 1);                                      // b: 10
        $this->accept($question, $answer);                                 // b: +15 = 25

        DB::enableQueryLog();
        $rows = User::withReputation()->whereIn('users.id', [$a->id, $b->id, $c->id])->get();
        $queries = count(DB::getQueryLog());

        $this->assertSame(1, $queries);
        $this->assertEquals(
            [$a->id => 10, $b->id => 25, $c->id => 0],
            $rows->pluck('reputation', 'id')->all()
        );
    }

    public function test_the_profile_shows_reputation(): void
    {
        $owner = User::factory()->create();
        $question = Question::factory()->for($owner)->create();
        foreach (User::factory()->count(5)->create() as $voter) {
            $this->vote($voter, $question, 1);
        }

        $response = $this->get($owner->profileUrl())->assertOk();

        $this->assertSame(25, $response->viewData('stats')['reputation']);
        $response->assertSee('data-stat="reputation"', false);
    }

    public function test_search_results_show_author_reputation_without_extra_queries(): void
    {
        $seed = function (int $from, int $to): void {
            for ($i = $from; $i <= $to; $i++) {
                $author = User::factory()->create();
                $question = Question::factory()->for($author)->create(['title' => "Queue topic number {$i}"]);
                $this->vote(User::factory()->create(), $question, 1);
            }
        };

        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('search', ['q' => 'queue']))->assertOk();

            return count(DB::getQueryLog());
        };

        $seed(1, 2);
        $small = $count();

        $seed(3, 10);
        $large = $count();

        $this->get(route('search', ['q' => 'queue']))
            ->assertOk()
            ->assertSee('data-reputation="5"', false);

        $this->assertSame($small, $large, "Search ran {$small} queries for 2 authors but {$large} for 10 (N+1)");
    }
}