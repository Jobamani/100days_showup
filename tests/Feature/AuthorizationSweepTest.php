<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Comment;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthorizationSweepTest extends TestCase
{
    use RefreshDatabase;

    private function hiddenQuestion(array $attrs = []): Question
    {
        return Question::factory()->create($attrs + ['hidden_at' => now()]);
    }

    // ---- structure: no write route on content may skip the guard ----

    public function test_every_write_route_on_content_goes_through_the_visibility_guard(): void
    {
        $unguarded = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => collect($route->methods())->diff(['GET', 'HEAD'])->isNotEmpty())
            ->filter(fn ($route) => collect($route->parameterNames())->intersect(['question', 'answer', 'comment'])->isNotEmpty())
            ->reject(fn ($route) => str_ends_with((string) $route->getName(), '.report'))   // reporting stays open
            ->reject(fn ($route) => in_array('content-visible', $route->gatherMiddleware(), true))
            ->map(fn ($route) => $route->methods()[0].' '.$route->uri())
            ->values()
            ->all();

        $this->assertSame([], $unguarded, 'These write routes need the content-visible middleware.');
    }

    // ---- hidden content refuses writes from people who cannot see it ----

    public function test_nobody_can_answer_a_hidden_question_by_posting_directly(): void
    {
        $question = $this->hiddenQuestion();

        $this->actingAs(User::factory()->create())
            ->post(route('questions.answers.store', $question), ['body' => 'A reasonably long answer body for the test.'])
            ->assertNotFound();

        $this->assertSame(0, Answer::count());
    }

    public function test_nobody_can_comment_on_a_hidden_question(): void
    {
        $question = $this->hiddenQuestion();

        $this->actingAs(User::factory()->create())
            ->post(route('questions.comments.store', $question), ['comment' => 'hello there'])
            ->assertNotFound();

        $this->assertSame(0, Comment::count());
    }

    public function test_nobody_can_vote_on_a_hidden_question(): void
    {
        $question = $this->hiddenQuestion();

        $this->actingAs(User::factory()->create())
            ->post(route('questions.vote', $question), ['value' => 1])
            ->assertNotFound();
    }

    public function test_an_answer_on_a_hidden_question_is_hidden_with_it(): void
    {
        $answer = Answer::factory()->create(['question_id' => $this->hiddenQuestion()->id]);

        $this->actingAs(User::factory()->create())
            ->post(route('answers.vote', $answer), ['value' => 1])
            ->assertNotFound();
    }

    public function test_a_question_author_cannot_accept_an_answer_they_cannot_see(): void
    {
        $question = Question::factory()->create();
        $answer = Answer::factory()->create(['question_id' => $question->id, 'hidden_at' => now()]);

        $this->actingAs($question->user)
            ->post(route('answers.accept', $answer))
            ->assertNotFound();

        $this->assertNull($question->refresh()->accepted_answer_id);
    }

    public function test_the_author_can_still_comment_on_their_own_hidden_question(): void
    {
        $question = $this->hiddenQuestion();

        $this->actingAs($question->user)
            ->post(route('questions.comments.store', $question), ['comment' => 'a clarification'])
            ->assertRedirect();

        $this->assertSame(1, Comment::count());
    }

    public function test_visible_content_is_unaffected(): void
    {
        $question = Question::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('questions.comments.store', $question), ['comment' => 'hello there'])
            ->assertRedirect();

        $this->assertSame(1, Comment::count());
    }

    // ---- profile page: no leaks, honest counts ----

    public function test_profile_counts_leave_out_hidden_items(): void
    {
        $user = User::factory()->create();
        Question::factory()->create(['user_id' => $user->id]);
        Question::factory()->create(['user_id' => $user->id, 'hidden_at' => now()]);
        Answer::factory()->count(2)->create(['user_id' => $user->id]);
        Answer::factory()->create(['user_id' => $user->id, 'hidden_at' => now()]);

        $this->get($user->profileUrl())
            ->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['questions'] === 1 && $stats['answers'] === 2);
    }

    public function test_hidden_answers_are_left_out_of_the_profile_list(): void
    {
        $user = User::factory()->create();
        $question = Question::factory()->create(['title' => 'Title behind a hidden answer']);
        Answer::factory()->create(['user_id' => $user->id, 'question_id' => $question->id, 'hidden_at' => now()]);

        $this->get($user->profileUrl())
            ->assertOk()
            ->assertDontSee('Title behind a hidden answer');
    }

    public function test_a_hidden_questions_title_does_not_leak_through_an_answer(): void
    {
        $user = User::factory()->create();
        $question = $this->hiddenQuestion(['title' => 'Secret question title']);
        Answer::factory()->create(['user_id' => $user->id, 'question_id' => $question->id]);

        $this->get($user->profileUrl())
            ->assertOk()
            ->assertDontSee('Secret question title');
    }
}