<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\Answer;
use App\Models\Comment;
use App\Models\Question;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ModerationActionsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function reportOn($target, array $attrs = []): Report
    {
        return Report::factory()->forReportable($target)->create($attrs);
    }

    // ---- dismiss ----

    public function test_admin_dismisses_and_the_resolution_is_recorded(): void
    {
        $admin = $this->admin();
        $report = $this->reportOn(Question::factory()->create());

        $this->actingAs($admin)->post(route('admin.reports.dismiss', $report))->assertRedirect();

        $report->refresh();
        $this->assertSame(ReportStatus::Dismissed, $report->status);
        $this->assertSame($admin->id, $report->resolved_by);
        $this->assertNotNull($report->resolved_at);
    }

    public function test_regular_users_cannot_dismiss(): void
    {
        $report = $this->reportOn(Question::factory()->create());

        $this->actingAs(User::factory()->create())
            ->post(route('admin.reports.dismiss', $report))
            ->assertForbidden();

        $this->assertSame(ReportStatus::Open, $report->refresh()->status);
    }

    public function test_editors_cannot_dismiss(): void
    {
        $report = $this->reportOn(Question::factory()->create());

        $this->actingAs(User::factory()->create(['role' => Role::Editor]))
            ->post(route('admin.reports.dismiss', $report))
            ->assertForbidden();
    }

    public function test_guests_cannot_dismiss(): void
    {
        $report = $this->reportOn(Question::factory()->create());

        $this->post(route('admin.reports.dismiss', $report))->assertRedirect(route('login'));
    }

    public function test_a_second_resolution_does_not_overwrite_the_first(): void
    {
        $first = $this->admin();
        $second = $this->admin();
        $report = $this->reportOn(Question::factory()->create());

        $this->actingAs($first)->post(route('admin.reports.dismiss', $report));
        $this->actingAs($second)
            ->post(route('admin.reports.dismiss', $report))
            ->assertSessionHas('status', 'This report was already resolved.');

        $this->assertSame($first->id, $report->refresh()->resolved_by);
    }

    // ---- remove content ----

    public function test_removing_deletes_a_question_and_closes_its_report(): void
    {
        $admin = $this->admin();
        $question = Question::factory()->create();
        $report = $this->reportOn($question);

        $this->actingAs($admin)->post(route('admin.reports.remove', $report))->assertRedirect();

        $this->assertNull(Question::find($question->id));
        $report->refresh();
        $this->assertSame(ReportStatus::Actioned, $report->status);
        $this->assertSame($admin->id, $report->resolved_by);
    }

    public function test_removing_an_answer_keeps_its_question(): void
    {
        $answer = Answer::factory()->create();
        $report = $this->reportOn($answer);

        $this->actingAs($this->admin())->post(route('admin.reports.remove', $report));

        $this->assertNull(Answer::find($answer->id));
        $this->assertNotNull(Question::find($answer->question_id));
    }

    public function test_removing_a_comment(): void
    {
        $question = Question::factory()->create();
        $comment = Comment::factory()->create([
            'commentable_type' => 'question',
            'commentable_id' => $question->id,
        ]);
        $report = $this->reportOn($comment);

        $this->actingAs($this->admin())->post(route('admin.reports.remove', $report));

        $this->assertNull(Comment::find($comment->id));
        $this->assertNotNull(Question::find($question->id));
    }

    public function test_removing_closes_every_open_report_on_that_target_only(): void
    {
        $target = Question::factory()->create();
        $other = Question::factory()->create();
        $a = $this->reportOn($target);
        $b = $this->reportOn($target);
        $elsewhere = $this->reportOn($other);

        $this->actingAs($this->admin())->post(route('admin.reports.remove', $a));

        $this->assertSame(ReportStatus::Actioned, $b->refresh()->status);
        $this->assertSame(ReportStatus::Open, $elsewhere->refresh()->status);
    }

    public function test_reports_survive_the_removal(): void
    {
        $report = $this->reportOn(Question::factory()->create());

        $this->actingAs($this->admin())->post(route('admin.reports.remove', $report));

        $this->assertSame(1, Report::count());
    }

    public function test_removing_content_that_is_already_gone_just_closes_the_report(): void
    {
        $question = Question::factory()->create();
        $report = $this->reportOn($question);
        DB::table('questions')->where('id', $question->id)->delete();

        $this->actingAs($this->admin())->post(route('admin.reports.remove', $report))->assertRedirect();

        $this->assertSame(ReportStatus::Actioned, $report->refresh()->status);
    }

    public function test_a_resolved_report_cannot_trigger_a_removal(): void
    {
        $question = Question::factory()->create();
        $report = $this->reportOn($question, ['status' => ReportStatus::Dismissed]);

        $this->actingAs($this->admin())
            ->post(route('admin.reports.remove', $report))
            ->assertForbidden();

        $this->assertNotNull(Question::find($question->id));
    }

    public function test_regular_users_cannot_remove(): void
    {
        $question = Question::factory()->create();
        $report = $this->reportOn($question);

        $this->actingAs(User::factory()->create())
            ->post(route('admin.reports.remove', $report))
            ->assertForbidden();

        $this->assertNotNull(Question::find($question->id));
    }

    // ---- ban / unban ----

   public function test_banning_the_author_closes_the_report_and_revokes_api_tokens(): void
{
    $admin = $this->admin();
    $question = Question::factory()->create();
    $report = $this->reportOn($question);

    $token = $question->user->createToken('before-ban');
    $tokenId = $token->accessToken->id;

    $this->actingAs($admin)
        ->post(route('admin.reports.ban', $report))
        ->assertRedirect();

    $this->assertNotNull($question->user->refresh()->banned_at);

    $this->assertDatabaseMissing('personal_access_tokens', [
        'id' => $tokenId,
    ]);

    $report->refresh();

    $this->assertSame(ReportStatus::Actioned, $report->status);
    $this->assertSame($admin->id, $report->resolved_by);
}

    public function test_a_banned_user_is_logged_out_on_the_next_request(): void
    {
        $question = Question::factory()->create();
        $report = $this->reportOn($question);
        $this->actingAs($this->admin())->post(route('admin.reports.ban', $report));

        $this->actingAs($question->user->fresh())
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_admins_cannot_ban_themselves(): void
    {
        $admin = $this->admin();
        $report = $this->reportOn(Question::factory()->create(['user_id' => $admin->id]));

        $this->actingAs($admin)->post(route('admin.reports.ban', $report))->assertForbidden();

        $this->assertNull($admin->refresh()->banned_at);
    }

    public function test_admins_cannot_ban_other_admins(): void
    {
        $other = $this->admin();
        $report = $this->reportOn(Question::factory()->create(['user_id' => $other->id]));

        $this->actingAs($this->admin())->post(route('admin.reports.ban', $report))->assertForbidden();

        $this->assertNull($other->refresh()->banned_at);
    }

    public function test_editors_cannot_ban(): void
    {
        $question = Question::factory()->create();
        $report = $this->reportOn($question);

        $this->actingAs(User::factory()->create(['role' => Role::Editor]))
            ->post(route('admin.reports.ban', $report))
            ->assertForbidden();

        $this->assertNull($question->user->refresh()->banned_at);
    }

    public function test_banning_when_the_content_is_gone_explains_instead_of_failing(): void
    {
        $question = Question::factory()->create();
        $report = $this->reportOn($question);
        DB::table('questions')->where('id', $question->id)->delete();

        $this->actingAs($this->admin())
            ->post(route('admin.reports.ban', $report))
            ->assertSessionHas('status', 'The content is gone, so its author is unknown.');
    }

    public function test_unban_clears_the_flag(): void
    {
        $user = User::factory()->create(['banned_at' => now()]);

        $this->actingAs($this->admin())->delete(route('admin.users.unban', $user))->assertRedirect();

        $this->assertNull($user->refresh()->banned_at);
    }

    public function test_regular_users_cannot_unban(): void
    {
        $user = User::factory()->create(['banned_at' => now()]);

        $this->actingAs(User::factory()->create())
            ->delete(route('admin.users.unban', $user))
            ->assertForbidden();

        $this->assertNotNull($user->refresh()->banned_at);
    }

    // ---- the page ----

    public function test_open_reports_show_action_buttons_and_resolved_ones_do_not(): void
    {
        $open = $this->reportOn(Question::factory()->create());
        $done = $this->reportOn(Question::factory()->create(), ['status' => ReportStatus::Dismissed]);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.reports.index'))
            ->assertSee(route('admin.reports.dismiss', $open))
            ->assertSee(route('admin.reports.remove', $open))
            ->assertSee(route('admin.reports.ban', $open));

        $this->actingAs($admin)->get(route('admin.reports.index', ['status' => 'dismissed']))
            ->assertDontSee(route('admin.reports.dismiss', $done))
            ->assertDontSee(route('admin.reports.remove', $done));
    }

    public function test_banned_authors_show_unban_instead_of_ban(): void
    {
        $author = User::factory()->create(['banned_at' => now()]);
        $report = $this->reportOn(Question::factory()->create(['user_id' => $author->id]));

        $this->actingAs($this->admin())->get(route('admin.reports.index'))
            ->assertSee(route('admin.users.unban', $author))
            ->assertDontSee(route('admin.reports.ban', $report));
    }
}