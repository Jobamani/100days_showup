<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Enums\Role;
use App\Models\Answer;
use App\Models\AuditLog;
use App\Models\Comment;
use App\Models\Question;
use App\Models\Report;
use App\Models\User;
use App\Support\ModerationVisibility;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Tag;

class AutoHideTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'moderation.auto_hide_threshold' => 3,
            'moderation.min_reporter_age_days' => 1,
            'moderation.daily_report_cap' => 20,
        ]);
    }

    private function seasoned(): User
    {
        return User::factory()->create(['created_at' => now()->subDays(3)]);
    }

    private function reportAs(User $reporter, string $routeName, Model $target): void
    {
        $this->actingAs($reporter)->post(route($routeName, $target), ['reason' => 'spam']);
    }

    private function pileOn(string $routeName, Model $target, int $times): void
    {
        for ($i = 0; $i < $times; $i++) {
            $this->reportAs($this->seasoned(), $routeName, $target);
        }
    }

    private function showUrl(Question $question): string
    {
        return route('questions.show', [$question, $question->slug]);
    }

    // ---- the threshold ----

    public function test_three_eligible_reporters_hide_a_question(): void
    {
        $question = Question::factory()->create();

        $this->pileOn('questions.report', $question, 3);

        $this->assertNotNull($question->refresh()->hidden_at);
    }

    public function test_two_reporters_are_not_enough(): void
    {
        $question = Question::factory()->create();

        $this->pileOn('questions.report', $question, 2);

        $this->assertNull($question->refresh()->hidden_at);
    }

    public function test_brand_new_accounts_do_not_count(): void
    {
        $question = Question::factory()->create();

        for ($i = 0; $i < 3; $i++) {
            $this->reportAs(User::factory()->create(), 'questions.report', $question);
        }

        $this->assertSame(3, Report::count());
        $this->assertNull($question->refresh()->hidden_at);
    }

    public function test_banned_reporters_do_not_count(): void
    {
        $question = Question::factory()->create();
        foreach ([null, null, now()] as $bannedAt) {
            $reporter = User::factory()->create(['created_at' => now()->subDays(3), 'banned_at' => $bannedAt]);
            Report::factory()->for($reporter, 'user')->forReportable($question)->create();
        }

        ModerationVisibility::refresh($question->fresh());

        $this->assertNull($question->refresh()->hidden_at);
    }

    public function test_answers_and_comments_hide_the_same_way(): void
    {
        $answer = Answer::factory()->create();
        $comment = Comment::factory()->create([
            'commentable_type' => 'question',
            'commentable_id' => Question::factory()->create()->id,
        ]);

        $this->pileOn('answers.report', $answer, 3);
        $this->pileOn('comments.report', $comment, 3);

        $this->assertNotNull($answer->refresh()->hidden_at);
        $this->assertNotNull($comment->refresh()->hidden_at);
    }

    public function test_staff_content_is_never_auto_hidden(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->create(['role' => Role::Editor]);
        $byAdmin = Question::factory()->create(['user_id' => $admin->id]);
        $byEditor = Question::factory()->create(['user_id' => $editor->id]);

        $this->pileOn('questions.report', $byAdmin, 3);
        $this->pileOn('questions.report', $byEditor, 3);

        $this->assertNull($byAdmin->refresh()->hidden_at);
        $this->assertNull($byEditor->refresh()->hidden_at);
    }

    public function test_extra_reports_do_not_move_the_hidden_timestamp(): void
    {
        $question = Question::factory()->create();
        $this->pileOn('questions.report', $question, 3);
        $first = $question->refresh()->hidden_at->toDateTimeString();

        $this->travel(2)->hours();
        $this->pileOn('questions.report', $question, 1);

        $this->assertSame($first, $question->refresh()->hidden_at->toDateTimeString());
    }

    // ---- coming back ----

    public function test_dismissing_below_the_threshold_restores_the_content(): void
    {
        $question = Question::factory()->create();
        $this->pileOn('questions.report', $question, 3);
        $report = Report::first();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.reports.dismiss', $report));

        $this->assertNull($question->refresh()->hidden_at);
    }

    public function test_it_stays_hidden_while_enough_reports_remain_open(): void
    {
        $question = Question::factory()->create();
        $this->pileOn('questions.report', $question, 4);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.reports.dismiss', Report::first()));

        $this->assertNotNull($question->refresh()->hidden_at);
    }

    // ---- what people see ----

    public function test_guests_see_a_placeholder_instead_of_a_hidden_question(): void
    {
        $question = Question::factory()->create(['body' => 'Secret body text', 'hidden_at' => now()]);

        $this->get($this->showUrl($question))
            ->assertOk()
            ->assertSee('This question is hidden while it is reviewed.')
            ->assertDontSee('Secret body text');
    }

    public function test_other_signed_in_users_get_the_placeholder_too(): void
    {
        $question = Question::factory()->create(['body' => 'Secret body text', 'hidden_at' => now()]);

        $this->actingAs(User::factory()->create())->get($this->showUrl($question))
            ->assertSee('This question is hidden while it is reviewed.')
            ->assertDontSee('Secret body text');
    }

    public function test_the_author_still_sees_it_with_a_banner(): void
    {
        $question = Question::factory()->create(['body' => 'Secret body text', 'hidden_at' => now()]);

        $this->actingAs($question->user)->get($this->showUrl($question))
            ->assertSee('Secret body text')
            ->assertSee('Hidden pending review');
    }

    public function test_moderators_still_see_it_with_a_banner(): void
    {
        $question = Question::factory()->create(['body' => 'Secret body text', 'hidden_at' => now()]);

        $this->actingAs(User::factory()->admin()->create())->get($this->showUrl($question))
            ->assertSee('Secret body text')
            ->assertSee('Hidden pending review');
    }

    public function test_a_hidden_answer_is_replaced_by_a_placeholder(): void
    {
        $question = Question::factory()->create();
        Answer::factory()->create(['question_id' => $question->id, 'body' => 'Secret answer body', 'hidden_at' => now()]);

        $this->get($this->showUrl($question))
            ->assertSee('[hidden pending review]')
            ->assertDontSee('Secret answer body');
    }

    public function test_a_hidden_comment_is_replaced_by_a_placeholder(): void
    {
        $question = Question::factory()->create();
        Comment::factory()->create([
            'commentable_type' => 'question',
            'commentable_id' => $question->id,
            'body' => 'Secret comment body',
            'hidden_at' => now(),
        ]);

        $this->get($this->showUrl($question))
            ->assertSee('[hidden pending review]')
            ->assertDontSee('Secret comment body');
    }

    public function test_hidden_questions_are_left_out_of_a_profile_list(): void
    {
        $user = User::factory()->create();
        Question::factory()->create(['user_id' => $user->id, 'title' => 'Hidden title one', 'hidden_at' => now()]);
        Question::factory()->create(['user_id' => $user->id, 'title' => 'Visible title two']);

        $this->get($user->profileUrl())
            ->assertSee('Visible title two')
            ->assertDontSee('Hidden title one');
    }

    // ---- bulk reporting ----

    public function test_the_21st_report_in_a_day_is_refused(): void
    {
        $reporter = $this->seasoned();
        Report::factory()->count(20)->for($reporter, 'user')->create();

        $this->actingAs($reporter)
            ->post(route('questions.report', Question::factory()->create()), ['reason' => 'spam'])
            ->assertStatus(429);
    }

    public function test_reports_older_than_a_day_do_not_count_against_the_cap(): void
    {
        $reporter = $this->seasoned();
        Report::factory()->count(20)->for($reporter, 'user')->create(['created_at' => now()->subDays(2)]);

        $this->actingAs($reporter)
            ->post(route('questions.report', Question::factory()->create()), ['reason' => 'spam'])
            ->assertRedirect();
    }

    public function test_one_users_cap_does_not_block_others(): void
    {
        $heavy = $this->seasoned();
        Report::factory()->count(20)->for($heavy, 'user')->create();

        $this->actingAs($this->seasoned())
            ->post(route('questions.report', Question::factory()->create()), ['reason' => 'spam'])
            ->assertRedirect();
    }

    // ---- audit ----

    public function test_auto_hide_is_logged_once_as_the_system(): void
    {
        $question = Question::factory()->create();

        $this->pileOn('questions.report', $question, 3);
        $this->pileOn('questions.report', $question, 1);   // a 4th report changes nothing

        $logs = AuditLog::where('action', AuditAction::ContentAutoHidden->value)->get();
        $this->assertCount(1, $logs);
        $this->assertNull($logs->first()->actor_id);
        $this->assertSame('system', $logs->first()->actor_name);
        $this->assertSame('question', $logs->first()->subject_type);
        $this->assertSame($question->id, $logs->first()->subject_id);
    }

    public function test_auto_restore_is_logged(): void
    {
        $question = Question::factory()->create();
        $this->pileOn('questions.report', $question, 3);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.reports.dismiss', Report::first()));

        $this->assertSame(1, AuditLog::where('action', AuditAction::ContentAutoRestored->value)->count());
    }

    // ---- the queue ----

    public function test_the_queue_flags_auto_hidden_content(): void
    {
        $question = Question::factory()->create(['hidden_at' => now()]);
        Report::factory()->forReportable($question)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.reports.index'))
            ->assertSee('Auto-hidden');
    }

    public function test_hidden_questions_are_left_out_of_search(): void
    {
        Question::factory()->create(['title' => 'Needle hidden one', 'hidden_at' => now()]);
        Question::factory()->create(['title' => 'Needle visible two']);

        $this->get(route('search', ['q' => 'Needle']))
            ->assertOk()
            ->assertSee('Needle visible two')
            ->assertDontSee('Needle hidden one');
        }
   

    public function test_hidden_questions_are_left_out_of_a_tag_page(): void
    {
        $tag = Tag::forceCreate(['name' => 'caching', 'slug' => 'caching']);
        $hidden = Question::factory()->create(['title' => 'Hidden tagged one', 'hidden_at' => now()]);
        $shown = Question::factory()->create(['title' => 'Visible tagged two']);
        $hidden->tags()->attach($tag);
        $shown->tags()->attach($tag);

        $this->get(route('tags.show', ['tag' => $tag->slug]))
            ->assertSee('Visible tagged two')
            ->assertDontSee('Hidden tagged one');
    }
}