<?php

namespace Tests\Feature;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Answer;
use App\Models\Comment;
use App\Models\Question;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminReportQueueTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /** One report per content type, $each times. */
    private function seedReports(int $each): void
    {
        for ($i = 0; $i < $each; $i++) {
            $question = Question::factory()->create();
            $answer = Answer::factory()->create();
            $comment = Comment::factory()->create([
                'commentable_type' => 'question',
                'commentable_id' => $question->id,
            ]);

            foreach ([$question, $answer, $comment] as $target) {
                Report::factory()->forReportable($target)->create();
            }
        }
    }

    private function queryCount(User $admin): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('admin.reports.index'))->assertRedirect(route('login'));
    }

    public function test_regular_users_get_403(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.reports.index'))
            ->assertForbidden();
    }

    public function test_editors_get_403_only_admins_moderate(): void
    {
        $editor = User::factory()->create(['role' => \App\Enums\Role::Editor]);

        $this->actingAs($editor)->get(route('admin.reports.index'))->assertForbidden();
    }

    public function test_admins_can_open_the_queue(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.reports.index'))
            ->assertOk();
    }

    public function test_banned_admins_are_logged_out(): void
    {
        $admin = User::factory()->admin()->create(['banned_at' => now()]);

        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_default_view_shows_only_open_reports(): void
    {
        $open = Question::factory()->create(['title' => 'Open target title']);
        $closed = Question::factory()->create(['title' => 'Dismissed target title']);
        Report::factory()->forReportable($open)->create();
        Report::factory()->forReportable($closed)->dismissed()->create();

        $this->actingAs($this->admin())
            ->get(route('admin.reports.index'))
            ->assertSee('Open target title')
            ->assertDontSee('Dismissed target title');
    }

    public function test_status_filter_switches_the_list(): void
    {
        $open = Question::factory()->create(['title' => 'Open target title']);
        $closed = Question::factory()->create(['title' => 'Dismissed target title']);
        Report::factory()->forReportable($open)->create();
        Report::factory()->forReportable($closed)->dismissed()->create();

        $this->actingAs($this->admin())
            ->get(route('admin.reports.index', ['status' => 'dismissed']))
            ->assertSee('Dismissed target title')
            ->assertDontSee('Open target title');
    }

    public function test_invalid_status_is_a_validation_error(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.reports.index', ['status' => 'nonsense']))
            ->assertSessionHasErrors('status');
    }

    public function test_queue_paginates_and_keeps_the_filter(): void
    {
        Report::factory()->count(25)->dismissed()->create();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['status' => 'dismissed']))
            ->assertViewHas('reports', fn ($p) => $p->count() === 20 && $p->total() === 25)
            ->assertSee('status=dismissed&amp;page=2', false);

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['status' => 'dismissed', 'page' => 2]))
            ->assertViewHas('reports', fn ($p) => $p->count() === 5);
    }

    public function test_deleted_content_shows_content_removed(): void
    {
        $question = Question::factory()->create();
        Report::factory()->forReportable($question)->create();

        // bypass model hooks, like the prune tests do
        DB::table('questions')->where('id', $question->id)->delete();

        $this->actingAs($this->admin())
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Content removed');
    }

    public function test_shows_reason_label_and_reporter_name(): void
    {
        $reporter = User::factory()->create(['name' => 'Rita Reporter']);
        Report::factory()->for($reporter, 'user')->create(['reason' => ReportReason::OffTopic]);

        $this->actingAs($this->admin())
            ->get(route('admin.reports.index'))
            ->assertSee('Rita Reporter')
            ->assertSee('Off topic');
    }

    public function test_query_count_does_not_grow_with_the_number_of_reports(): void
    {
        $admin = $this->admin();

        $this->seedReports(1);
        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk(); // warm-up
        $few = $this->queryCount($admin);

        $this->seedReports(4);
        $many = $this->queryCount($admin);

        $this->assertSame($few, $many);
    }

    public function test_content_excerpt_is_escaped(): void
    {
        $answer = Answer::factory()->create(['body' => '<script>alert(1)</script>']);
        Report::factory()->forReportable($answer)->create();

        $this->actingAs($this->admin())
            ->get(route('admin.reports.index'))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_nav_link_is_for_admins_only(): void
    {
        $url = route('admin.reports.index');

        $this->actingAs($this->admin())->get(route('dashboard'))->assertSee($url);
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertDontSee($url);
    }
}