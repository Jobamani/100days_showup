<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    use RefreshDatabase;

    private function profile(User $user, array $query = [])
    {
        $url = $user->profileUrl();

        return $this->get($query ? $url.'?'.http_build_query($query) : $url);
    }

    private function answerBy(User $author, ?Question $question = null): Answer
    {
        return Answer::factory()
            ->for($question ?? Question::factory()->create())
            ->for($author)
            ->create();
    }

    private function seedActivity(User $user, int $count): void
    {
        Question::factory()->for($user)->count($count)->create()->each(function (Question $question) {
            $slug = 'tag-'.$question->id;
            $question->tags()->attach(Tag::forceCreate(['name' => $slug, 'slug' => $slug]));
        });

        Answer::factory()->for($user)->count($count)->create();
    }

    private function queriesFor(User $user): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->profile($user)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_guests_can_view_a_public_profile(): void
    {
        $user = User::factory()->create(['name' => 'Ada Lovelace', 'bio' => 'I write about engines.']);

        $this->profile($user)->assertOk()
            ->assertSee('Ada Lovelace')
            ->assertSee('I write about engines.');
    }

    public function test_the_email_is_never_shown(): void
    {
        $user = User::factory()->create(['email' => 'private.person@example.test']);
        Question::factory()->for($user)->create();

        $this->profile($user)->assertOk()->assertDontSee('private.person@example.test');
    }

    public function test_banned_and_unknown_users_return_404(): void
    {
        $banned = User::factory()->create();
        $banned->forceFill(['banned_at' => now()])->save();

        $ok = User::factory()->create();
        $this->profile($ok)->assertOk(); // proves the 404 below comes from the ban, not the route

        $this->profile($banned)->assertNotFound();
        $this->get('/users/999999')->assertNotFound();
    }

    public function test_the_canonical_slug_is_enforced(): void
    {
        $user = User::factory()->create(['name' => 'Ada Lovelace']);

        $this->get('/users/'.$user->id)->assertStatus(301)->assertRedirect($user->profileUrl());
        $this->get('/users/'.$user->id.'/wrong-slug')->assertStatus(301)->assertRedirect($user->profileUrl());
        $this->profile($user)->assertOk();
    }

    public function test_lists_show_only_this_users_questions_and_answers(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $mine = Question::factory()->for($user)->create(['title' => 'My own question here']);
        $theirs = Question::factory()->for($other)->create(['title' => 'Someone elses question']);
        $myAnswer = $this->answerBy($user, $theirs);
        $this->answerBy($other, $mine);

        $response = $this->profile($user)->assertOk()
            ->assertSee($mine->title)
            ->assertSee(route('questions.show', [$theirs, $theirs->slug]), false);

        $this->assertSame([$mine->id], $response->viewData('questions')->pluck('id')->all());
        $this->assertSame([$myAnswer->id], $response->viewData('answers')->pluck('id')->all());
    }

    public function test_stats_count_questions_answers_and_accepted(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Question::factory()->for($user)->count(2)->create();
        $mineQuestion = Question::factory()->for($user)->create();

        $q1 = Question::factory()->for($other)->create();
        $mine = $this->answerBy($user, $q1);
        $this->answerBy($user, Question::factory()->create());
        $this->answerBy($user, Question::factory()->create());
        $q1->forceFill(['accepted_answer_id' => $mine->id])->save();

        // another user's accepted answer must not count for this profile
        $theirs = $this->answerBy($other, $mineQuestion);
        $mineQuestion->forceFill(['accepted_answer_id' => $theirs->id])->save();

        $stats = $this->profile($user)->assertOk()->viewData('stats');
        $this->assertSame(
            ['questions' => 3, 'answers' => 3, 'accepted' => 1],
            \Illuminate\Support\Arr::except($stats, 'reputation')            
        );
    }

    public function test_name_and_bio_are_escaped(): void
    {
        $user = User::factory()->create(['name' => '<i>Eve</i>', 'bio' => '<b>bold bio</b>']);

        $this->profile($user)->assertOk()
            ->assertSee(e('<i>Eve</i>'), false)
            ->assertDontSee('<i>Eve</i>', false)
            ->assertSee(e('<b>bold bio</b>'), false)
            ->assertDontSee('<b>bold bio</b>', false);
    }

    public function test_questions_and_answers_paginate_independently(): void
    {
        $user = User::factory()->create();
        Question::factory()->for($user)->count(12)->create();
        Answer::factory()->for($user)->count(12)->create();

        $this->profile($user)->assertOk()
            ->assertSee('questions_page=2', false)
            ->assertSee('answers_page=2', false);

        $response = $this->profile($user, ['questions_page' => 2])->assertOk();
        $this->assertSame(2, $response->viewData('questions')->currentPage());
        $this->assertSame(1, $response->viewData('answers')->currentPage());
    }

    public function test_query_count_does_not_grow_with_activity(): void
    {
        $user = User::factory()->create();

        $this->seedActivity($user, 2);
        $small = $this->queriesFor($user);

        $this->seedActivity($user, 8);
        $large = $this->queriesFor($user);

        $this->assertSame($small, $large, "Queries grew from {$small} to {$large}: N+1 on the profile page.");
    }

    public function test_authors_link_to_their_profiles_on_the_question_page(): void
    {
        $asker = User::factory()->create(['name' => 'Asker Person']);
        $answerer = User::factory()->create(['name' => 'Answer Person']);
        $commenter = User::factory()->create(['name' => 'Comment Person']);

        $question = Question::factory()->for($asker)->create();
        $this->answerBy($answerer, $question);
        $question->comments()->create(['user_id' => $commenter->id, 'body' => 'A helpful comment']);

        $this->get(route('questions.show', [$question, $question->slug]))->assertOk()
            ->assertSee($asker->profileUrl(), false)
            ->assertSee($answerer->profileUrl(), false)
            ->assertSee($commenter->profileUrl(), false);
    }

    public function test_authors_link_to_their_profiles_in_search_results(): void
    {
        $author = User::factory()->create(['name' => 'Search Author']);
        Question::factory()->for($author)->create(['title' => 'Linked author question']);

        $this->get(route('search', ['q' => 'Linked author']))->assertOk()
            ->assertSee($author->profileUrl(), false);
    }
}