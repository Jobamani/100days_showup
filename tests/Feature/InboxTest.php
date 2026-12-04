<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use App\Notifications\NewAnswerOnYourQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class InboxTest extends TestCase
{
    use RefreshDatabase;

    /** A real "new answer" notification for $owner, created through the app. */
    private function noteFor(User $owner): array
    {
        $question = Question::factory()->for($owner)->create();
        $answer = Answer::factory()->for($question)->for(User::factory()->create())->create();
        $note = $owner->notifications()->where('data->answer_id', $answer->id)->firstOrFail();

        return [$note, $question];
    }

    /** Raw unread rows, inserted before any page view so the cache stays cold. */
    private function unread(User $user, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $user->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => NewAnswerOnYourQuestion::class,
                'data' => ['type' => 'answer.created'],
            ]);
        }
    }

    private function notificationQueries(): int
    {
        return collect(DB::getQueryLog())
            ->filter(fn ($q) => str_contains($q['query'], 'notifications'))
            ->count();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('inbox.index'))->assertRedirect(route('login'));
        $this->post(route('inbox.read-all'))->assertRedirect(route('login'));
    }

    public function test_the_inbox_shows_only_your_notifications(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $answerer = User::factory()->create();
        $qa = Question::factory()->for($a)->create(['title' => 'Alpha question about queues']);
        $qb = Question::factory()->for($b)->create(['title' => 'Bravo question about caching']);
        Answer::factory()->for($qa)->for($answerer)->create();
        Answer::factory()->for($qb)->for($answerer)->create();

        $this->actingAs($a)->get(route('inbox.index'))
            ->assertOk()
            ->assertSee('Alpha question about queues')
            ->assertDontSee('Bravo question about caching');
    }

    public function test_the_inbox_is_paginated(): void
    {
        $owner = User::factory()->create();
        $question = Question::factory()->for($owner)->create();
        Answer::factory()->for($question)->for(User::factory()->create())->count(17)->create();

        $page1 = $this->actingAs($owner)->get(route('inbox.index'))->assertOk();
        $this->assertSame(17, $page1->viewData('notifications')->total());
        $this->assertCount(15, $page1->viewData('notifications'));

        $page2 = $this->actingAs($owner)->get(route('inbox.index', ['page' => 2]))->assertOk();
        $this->assertCount(2, $page2->viewData('notifications'));
    }

    public function test_stored_names_and_titles_are_escaped(): void
    {
        $asker = User::factory()->create();
        $evil = User::factory()->create(['name' => '<script>alert(1)</script>']);
        $question = Question::factory()->for($asker)->create(['title' => '<b>Bold</b> title here']);
        Answer::factory()->for($question)->for($evil)->create();

        $this->actingAs($asker)->get(route('inbox.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;b&gt;Bold&lt;/b&gt; title here', false)
            ->assertDontSee('<b>Bold</b>', false);
    }

    public function test_opening_your_notification_marks_it_read_and_goes_to_the_question(): void
    {
        $owner = User::factory()->create();
        [$note, $question] = $this->noteFor($owner);
        $this->assertNull($note->read_at);

        $this->actingAs($owner)->post(route('inbox.read', $note->id))
            ->assertRedirect(route('questions.show', ['question' => $question->id, 'slug' => $question->slug]));

        $this->assertNotNull($note->fresh()->read_at);
    }

    public function test_you_cannot_open_someone_elses_notification(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        [$note] = $this->noteFor($owner);

        $this->actingAs($intruder)->post(route('inbox.read', $note->id))->assertNotFound();
        $this->assertNull($note->fresh()->read_at);

        $this->actingAs($intruder)->post(route('inbox.read', 'not-a-real-id'))->assertNotFound();
    }

    public function test_mark_all_read_only_affects_you(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $this->noteFor($a);
        $this->noteFor($a);
        $this->noteFor($b);

        $this->actingAs($a)->post(route('inbox.read-all'))->assertRedirect(route('inbox.index'));

        $this->assertSame(0, $a->unreadNotifications()->count());
        $this->assertSame(1, $b->unreadNotifications()->count());
    }

    public function test_the_badge_shows_the_unread_count(): void
    {
        $user = User::factory()->create();
        $this->unread($user, 3);

        $this->actingAs($user)->get(route('questions.create'))
            ->assertOk()
            ->assertSee('data-inbox-badge="3"', false);
    }

    public function test_the_badge_caps_at_99_plus(): void
    {
        $user = User::factory()->create();
        $this->unread($user, 100);

        $this->actingAs($user)->get(route('questions.create'))
            ->assertOk()
            ->assertSee('data-inbox-badge="99+"', false);
    }

    public function test_the_badge_updates_when_a_new_notification_arrives(): void
    {
        $owner = User::factory()->create();
        $this->noteFor($owner);

        $this->actingAs($owner)->get(route('questions.create'))
            ->assertSee('data-inbox-badge="1"', false);

        $this->noteFor($owner);

        $this->actingAs($owner)->get(route('questions.create'))
            ->assertSee('data-inbox-badge="2"', false);
    }

    public function test_the_badge_clears_after_opening_a_notification(): void
    {
        $owner = User::factory()->create();
        [$note] = $this->noteFor($owner);

        $this->actingAs($owner)->get(route('questions.create'))
            ->assertSee('data-inbox-badge="1"', false);

        $this->actingAs($owner)->post(route('inbox.read', $note->id));

        $this->actingAs($owner)->get(route('questions.create'))
            ->assertOk()
            ->assertDontSee('data-inbox-badge', false);
    }

    public function test_the_badge_clears_after_mark_all_read(): void
    {
        $owner = User::factory()->create();
        $this->noteFor($owner);
        $this->noteFor($owner);

        $this->actingAs($owner)->get(route('questions.create'))
            ->assertSee('data-inbox-badge="2"', false);

        $this->actingAs($owner)->post(route('inbox.read-all'));

        $this->actingAs($owner)->get(route('questions.create'))
            ->assertOk()
            ->assertDontSee('data-inbox-badge', false);
    }

    public function test_the_badge_costs_one_query_when_cold_and_none_when_warm(): void
    {
        $user = User::factory()->create();
        $this->unread($user, 3);

        DB::enableQueryLog();
        $this->actingAs($user)->get(route('questions.create'))->assertOk();
        $cold = $this->notificationQueries();

        DB::flushQueryLog();
        $this->actingAs($user)->get(route('questions.create'))->assertOk();
        $warm = $this->notificationQueries();

        $this->assertSame(1, $cold);
        $this->assertSame(0, $warm);
    }

    public function test_guests_see_no_badge_and_no_error(): void
    {
        $this->get(route('search'))
            ->assertOk()
            ->assertDontSee('data-inbox-badge', false);
    }
}