<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Enums\Role;
use App\Models\Answer;
use App\Models\AuditLog;
use App\Models\Question;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $attrs = []): User
    {
        return User::factory()->admin()->create($attrs);
    }

    private function reportOn($target): Report
    {
        return Report::factory()->forReportable($target)->create();
    }

    // ---- what gets logged ----

    public function test_dismissing_writes_one_entry(): void
    {
        $admin = $this->admin(['name' => 'Mona Moderator']);
        $report = $this->reportOn(Question::factory()->create());

        $this->actingAs($admin)->post(route('admin.reports.dismiss', $report));

        $this->assertSame(1, AuditLog::count());
        $log = AuditLog::first();
        $this->assertSame(AuditAction::ReportDismissed, $log->action);
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame('Mona Moderator', $log->actor_name);
        $this->assertSame($report->id, $log->report_id);
    }

    public function test_a_double_click_logs_only_once(): void
    {
        $admin = $this->admin();
        $report = $this->reportOn(Question::factory()->create());

        $this->actingAs($admin)->post(route('admin.reports.dismiss', $report));
        $this->actingAs($admin)->post(route('admin.reports.dismiss', $report));

        $this->assertSame(1, AuditLog::count());
    }

    public function test_removing_a_question_snapshots_what_was_removed(): void
    {
        $question = Question::factory()->create(['title' => 'Spammy title here']);
        $report = $this->reportOn($question);

        $this->actingAs($this->admin())->post(route('admin.reports.remove', $report));

        $log = AuditLog::first();
        $this->assertSame(AuditAction::ContentRemoved, $log->action);
        $this->assertSame('question', $log->subject_type);
        $this->assertSame($question->id, $log->subject_id);
        $this->assertSame($question->user_id, $log->target_user_id);
        $this->assertSame('Spammy title here', $log->meta['excerpt']);
        $this->assertSame('spam', $log->meta['reason']);
        $this->assertNull(Question::find($question->id));
    }

    public function test_the_excerpt_is_capped_at_200_characters(): void
    {
        $answer = Answer::factory()->create(['body' => str_repeat('long ', 200)]);
        $report = $this->reportOn($answer);

        $this->actingAs($this->admin())->post(route('admin.reports.remove', $report));

        $this->assertLessThanOrEqual(200, mb_strlen(AuditLog::first()->meta['excerpt']));
    }

    public function test_removing_content_that_is_already_gone_is_still_recorded(): void
    {
        $question = Question::factory()->create();
        $report = $this->reportOn($question);
        DB::table('questions')->where('id', $question->id)->delete();

        $this->actingAs($this->admin())->post(route('admin.reports.remove', $report));

        $log = AuditLog::first();
        $this->assertSame(AuditAction::ContentRemoved, $log->action);
        $this->assertTrue($log->meta['already_gone']);
        $this->assertNull($log->target_user_id);
    }

    public function test_banning_records_the_banned_user(): void
    {
        $question = Question::factory()->create();
        $report = $this->reportOn($question);

        $this->actingAs($this->admin())->post(route('admin.reports.ban', $report));

        $log = AuditLog::first();
        $this->assertSame(AuditAction::UserBanned, $log->action);
        $this->assertSame($question->user_id, $log->target_user_id);
        $this->assertSame($report->id, $log->report_id);
    }

    public function test_unbanning_records_the_user(): void
    {
        $user = User::factory()->create(['banned_at' => now()]);

        $this->actingAs($this->admin())->delete(route('admin.users.unban', $user));

        $log = AuditLog::first();
        $this->assertSame(AuditAction::UserUnbanned, $log->action);
        $this->assertSame($user->id, $log->target_user_id);
    }

    public function test_unbanning_someone_who_is_not_banned_writes_nothing(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin())->delete(route('admin.users.unban', $user));

        $this->assertSame(0, AuditLog::count());
    }

    public function test_refused_actions_write_nothing(): void
    {
        $report = $this->reportOn(Question::factory()->create());
        $this->actingAs(User::factory()->create())->post(route('admin.reports.dismiss', $report));

        $admin = $this->admin();
        $own = $this->reportOn(Question::factory()->create(['user_id' => $admin->id]));
        $this->actingAs($admin)->post(route('admin.reports.ban', $own))->assertForbidden();

        $this->assertSame(0, AuditLog::count());
    }

    public function test_if_the_log_cannot_be_written_the_action_does_not_happen(): void
    {
        $question = Question::factory()->create();
        $report = $this->reportOn($question);
        AuditLog::creating(fn () => throw new RuntimeException('log down'));
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($this->admin())->post(route('admin.reports.remove', $report));
            $this->fail('the failing log write should have surfaced');
        } catch (RuntimeException) {
            // expected
        }

        $this->assertNotNull(Question::find($question->id));
        $this->assertSame('open', $report->refresh()->status->value);
    }

    // ---- append-only ----

    public function test_entries_cannot_be_updated(): void
    {
        $log = AuditLog::record($this->admin(), AuditAction::UserBanned);

        $log->actor_name = 'someone else';

        $this->expectException(LogicException::class);
        $log->save();
    }

    public function test_entries_cannot_be_deleted(): void
    {
        $log = AuditLog::record($this->admin(), AuditAction::UserBanned);

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_the_table_has_no_updated_at(): void
    {
        $this->assertFalse(Schema::hasColumn('audit_logs', 'updated_at'));
        $this->assertTrue(Schema::hasColumn('audit_logs', 'created_at'));
    }

    public function test_entries_outlive_the_moderator_account(): void
    {
        $admin = $this->admin(['name' => 'Gone Admin']);
        AuditLog::record($admin, AuditAction::UserBanned);

        $admin->delete();

        $log = AuditLog::first();
        $this->assertNull($log->actor_id);
        $this->assertSame('Gone Admin', $log->actor_name);
    }

    // ---- the page ----

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('admin.audit.index'))->assertRedirect(route('login'));
    }

    public function test_regular_users_get_403(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.audit.index'))->assertForbidden();
    }

    public function test_editors_get_403(): void
    {
        $editor = User::factory()->create(['role' => Role::Editor]);

        $this->actingAs($editor)->get(route('admin.audit.index'))->assertForbidden();
    }

    public function test_admins_see_entries_with_readable_labels(): void
    {
        $admin = $this->admin(['name' => 'Mona Moderator']);
        AuditLog::record($admin, AuditAction::ReportDismissed, ['report_id' => 5]);
        AuditLog::record($admin, AuditAction::UserBanned, ['target_user_id' => 9]);

        $this->actingAs($admin)->get(route('admin.audit.index'))
            ->assertOk()
            ->assertSee('Mona Moderator')
            ->assertSee('Dismissed report')
            ->assertSee('Banned user');
    }

    public function test_the_action_filter_narrows_the_list(): void
    {
        $admin = $this->admin();
        AuditLog::record($admin, AuditAction::ReportDismissed);
        AuditLog::record($admin, AuditAction::UserBanned);

        $this->actingAs($admin)->get(route('admin.audit.index', ['action' => 'user_banned']))
            ->assertViewHas('logs', fn ($p) => $p->count() === 1 && $p->first()->action === AuditAction::UserBanned);
    }

    public function test_an_invalid_filter_is_a_validation_error(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.audit.index', ['action' => 'nonsense']))
            ->assertSessionHasErrors('action');
    }

    public function test_the_log_paginates_at_30(): void
    {
        $admin = $this->admin();
        for ($i = 0; $i < 35; $i++) {
            AuditLog::record($admin, AuditAction::ReportDismissed);
        }

        $this->actingAs($admin)->get(route('admin.audit.index'))
            ->assertViewHas('logs', fn ($p) => $p->count() === 30 && $p->total() === 35);
        $this->actingAs($admin)->get(route('admin.audit.index', ['page' => 2]))
            ->assertViewHas('logs', fn ($p) => $p->count() === 5);
    }

    public function test_names_are_escaped(): void
    {
        $admin = $this->admin(['name' => '<b>boom</b>']);
        AuditLog::record($admin, AuditAction::ReportDismissed);

        $this->actingAs($admin)->get(route('admin.audit.index'))
            ->assertDontSee('<b>boom</b>', false)
            ->assertSee('&lt;b&gt;boom&lt;/b&gt;', false);
    }

    public function test_query_count_does_not_grow_with_the_number_of_entries(): void
    {
        $admin = $this->admin();
        $count = function () use ($admin) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($admin)->get(route('admin.audit.index'))->assertOk();
            $n = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $n;
        };

        AuditLog::record($admin, AuditAction::UserBanned, ['target_user_id' => 1]);
        $this->actingAs($admin)->get(route('admin.audit.index'))->assertOk(); // warm-up
        $few = $count();

        for ($i = 0; $i < 20; $i++) {
            AuditLog::record($admin, AuditAction::ContentRemoved, ['subject_type' => 'answer', 'subject_id' => $i]);
        }

        $this->assertSame($few, $count());
    }

    public function test_the_nav_link_is_for_admins_only(): void
    {
        $url = route('admin.audit.index');

        $this->actingAs($this->admin())->get(route('dashboard'))->assertSee($url);
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertDontSee($url);
    }
}