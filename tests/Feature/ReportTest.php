<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Models\Answer;
use App\Models\Comment;
use App\Models\Question;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $question = Question::factory()->create();

        $this->post(route('questions.report', $question), ['reason' => 'spam'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_a_user_can_report_a_question(): void
    {
        $reporter = User::factory()->create();
        $question = Question::factory()->create();

        $this->actingAs($reporter)
            ->post(route('questions.report', $question), ['reason' => 'abuse', 'details' => 'Rude to other users'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('reports', [
            'user_id' => $reporter->id,
            'reportable_type' => 'question',
            'reportable_id' => $question->id,
            'reason' => 'abuse',
            'details' => 'Rude to other users',
            'status' => 'open',
        ]);
    }

    public function test_a_user_can_report_an_answer(): void
    {
        $reporter = User::factory()->create();
        $answer = Answer::factory()->create();

        $this->actingAs($reporter)
            ->post(route('answers.report', $answer), ['reason' => 'spam'])
            ->assertRedirect();

        $this->assertDatabaseHas('reports', [
            'user_id' => $reporter->id,
            'reportable_type' => 'answer',
            'reportable_id' => $answer->id,
            'reason' => 'spam',
        ]);
    }

    public function test_a_user_can_report_a_comment(): void
    {
        $reporter = User::factory()->create();
        $comment = Comment::factory()->for(Question::factory()->create(), 'commentable')->create();

        $this->actingAs($reporter)
            ->post(route('comments.report', $comment), ['reason' => 'off_topic'])
            ->assertRedirect();

        $this->assertDatabaseHas('reports', [
            'user_id' => $reporter->id,
            'reportable_type' => 'comment',
            'reportable_id' => $comment->id,
            'reason' => 'off_topic',
        ]);
    }

    public function test_you_cannot_report_your_own_content(): void
    {
        $user = User::factory()->create();
        $question = Question::factory()->for($user)->create();
        $answer = Answer::factory()->for($question)->for($user)->create();
        $comment = Comment::factory()->for($question, 'commentable')->for($user)->create();

        $this->actingAs($user)->post(route('questions.report', $question), ['reason' => 'spam'])->assertForbidden();
        $this->actingAs($user)->post(route('answers.report', $answer), ['reason' => 'spam'])->assertForbidden();
        $this->actingAs($user)->post(route('comments.report', $comment), ['reason' => 'spam'])->assertForbidden();

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_banned_users_cannot_report(): void
    {
        $banned = User::factory()->create();
        $banned->forceFill(['banned_at' => now()])->save();
        $question = Question::factory()->create();

        $this->actingAs($banned)
            ->post(route('questions.report', $question), ['reason' => 'spam'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_the_reason_must_be_one_of_the_allowed_values(): void
    {
        $reporter = User::factory()->create();
        $question = Question::factory()->create();

        $this->actingAs($reporter)
            ->post(route('questions.report', $question), ['reason' => 'because'])
            ->assertSessionHasErrors('reason');

        $this->actingAs($reporter)
            ->post(route('questions.report', $question), [])
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_something_else_requires_details(): void
    {
        $reporter = User::factory()->create();
        $question = Question::factory()->create();

        $this->actingAs($reporter)
            ->post(route('questions.report', $question), ['reason' => 'other'])
            ->assertSessionHasErrors('details');
        $this->assertDatabaseCount('reports', 0);

        $this->actingAs($reporter)
            ->post(route('questions.report', $question), ['reason' => 'other', 'details' => 'Looks like a scam link'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('reports', 1);
    }

    public function test_details_are_capped_at_500_characters(): void
    {
        $reporter = User::factory()->create();
        $question = Question::factory()->create();

        $this->actingAs($reporter)
            ->post(route('questions.report', $question), ['reason' => 'spam', 'details' => str_repeat('a', 501)])
            ->assertSessionHasErrors('details');

        $this->actingAs($reporter)
            ->post(route('questions.report', $question), ['reason' => 'spam', 'details' => str_repeat('a', 500)])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reports', 1);
    }

    public function test_reporting_the_same_item_twice_creates_one_report(): void
    {
        $reporter = User::factory()->create();
        $question = Question::factory()->create();

        $this->actingAs($reporter)->post(route('questions.report', $question), ['reason' => 'spam']);
        $this->actingAs($reporter)
            ->post(route('questions.report', $question), ['reason' => 'abuse'])
            ->assertRedirect()
            ->assertSessionHas('status', 'You already reported this.');

        $this->assertDatabaseCount('reports', 1);
        $this->assertDatabaseHas('reports', ['reason' => 'spam']);
    }

    public function test_different_users_can_report_the_same_item(): void
    {
        $question = Question::factory()->create();

        $this->actingAs(User::factory()->create())->post(route('questions.report', $question), ['reason' => 'spam']);
        $this->actingAs(User::factory()->create())->post(route('questions.report', $question), ['reason' => 'spam']);

        $this->assertDatabaseCount('reports', 2);
    }

    public function test_status_and_reporter_cannot_be_set_through_the_form(): void
    {
        $reporter = User::factory()->create();
        $other = User::factory()->create();
        $question = Question::factory()->create();

        $this->actingAs($reporter)->post(route('questions.report', $question), [
            'reason' => 'spam',
            'status' => 'actioned',
            'user_id' => $other->id,
            'resolved_by' => $other->id,
            'resolved_at' => now()->toDateTimeString(),
        ]);

        $report = Report::sole();
        $this->assertSame(ReportStatus::Open, $report->status);
        $this->assertSame($reporter->id, $report->user_id);
        $this->assertNull($report->resolved_by);
        $this->assertNull($report->resolved_at);
    }

    public function test_reporting_is_throttled(): void
    {
        $reporter = User::factory()->create();
        $questions = Question::factory()->count(11)->create();

        foreach ($questions->take(10) as $question) {
            $this->actingAs($reporter)
                ->post(route('questions.report', $question), ['reason' => 'spam'])
                ->assertRedirect();
        }

        $this->actingAs($reporter)
            ->post(route('questions.report', $questions[10]), ['reason' => 'spam'])
            ->assertStatus(429);
    }

    public function test_the_report_form_only_shows_for_signed_in_non_owners(): void
    {
        $owner = User::factory()->create();
        $question = Question::factory()->for($owner)->create();
        $url = route('questions.show', [$question, $question->slug]);
        $action = route('questions.report', $question);

        $this->get($url)->assertOk()->assertDontSee($action, false);
        $this->actingAs($owner)->get($url)->assertOk()->assertDontSee($action, false);
        $this->actingAs(User::factory()->create())->get($url)->assertOk()->assertSee($action, false);
    }

    public function test_answer_report_forms_skip_your_own_answers(): void
    {
        $viewer = User::factory()->create();
        $question = Question::factory()->create();
        $theirs = Answer::factory()->for($question)->create();
        $mine = Answer::factory()->for($question)->for($viewer)->create();
        $url = route('questions.show', [$question, $question->slug]);

        $this->actingAs($viewer)->get($url)
            ->assertOk()
            ->assertSee(route('answers.report', $theirs), false)
            ->assertDontSee(route('answers.report', $mine), false);
    }
}