<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    private function search(string $q = '', array $extra = [])
    {
        return $this->get(route('search', array_merge(['q' => $q], $extra)));
    }

    private function skipOnMysql(): void
    {
        if (DB::getDriverName() === 'mysql') {
            $this->markTestSkipped('Covers the LIKE fallback used outside MySQL.');
        }
    }

    private function queriesFor(string $term): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->search($term)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
  
    private function seedMatches(int $count): void
    {
        Question::factory()->count($count)
            ->sequence(fn ($s) => ['title' => "Cache tip {$s->index} ".uniqid()])
            ->create()
            ->each(function (Question $question) {
                $slug = 'tag-'.$question->id; // unique per question, so repeated calls never collide
                $question->tags()->attach(Tag::forceCreate(['name' => $slug, 'slug' => $slug]));
                Answer::factory()->for($question)->create();
            });
    }

    public function test_guests_can_search_by_title(): void
    {
        $hit = Question::factory()->create(['title' => 'How do Laravel queues retry?']);
        $miss = Question::factory()->create(['title' => 'Tailwind spacing question']);

        $this->search('queues')->assertOk()
            ->assertSee($hit->title)
            ->assertDontSee($miss->title);
    }

    public function test_search_matches_the_body_too(): void
    {
        $hit = Question::factory()->create([
            'title' => 'Unrelated headline',
            'body' => 'Use the dispatchAfterResponse helper for this',
        ]);

        $this->search('dispatchAfterResponse')->assertOk()->assertSee($hit->title);
    }

    public function test_no_results_shows_an_empty_state(): void
    {
        Question::factory()->create(['title' => 'Something else entirely']);

        $this->search('zzzzqqq')->assertOk()->assertSee('No questions found');
    }

    public function test_empty_query_shows_a_prompt_not_all_questions(): void
    {
        $question = Question::factory()->create(['title' => 'Should not be listed']);

        $this->search('')->assertOk()
            ->assertSee('Type at least 3 characters')
            ->assertDontSee($question->title);
    }

    public function test_query_length_is_validated_in_page(): void
    {
        $this->search('ab')->assertOk()
            ->assertSee('at least 3 characters')
            ->assertDontSee('No questions found');

        $this->search(str_repeat('a', 101))->assertOk()->assertSee('100 characters');
    }

    public function test_array_query_param_does_not_crash(): void
    {
        $this->get('/search?q[]=abc')->assertOk();
    }

    public function test_percent_and_underscore_are_literal(): void
    {
        $this->skipOnMysql();

        $percent = Question::factory()->create(['title' => 'Is 100% coverage worth it?']);
        $decoy = Question::factory()->create(['title' => 'Why 1000 tests feel slow']);
        $this->search('100%')->assertOk()->assertSee($percent->title)->assertDontSee($decoy->title);

        $under = Question::factory()->create(['title' => 'What is user_id for?']);
        $decoyTwo = Question::factory()->create(['title' => 'Does userXid matter?']);
        $this->search('user_id')->assertOk()->assertSee($under->title)->assertDontSee($decoyTwo->title);
    }

    public function test_the_search_term_is_escaped_in_the_page(): void
    {
        $term = '<script>alert(1)</script>';

        $this->search($term)->assertOk()
            ->assertSee(e($term), false)
            ->assertDontSee($term, false);
    }

    public function test_results_are_paginated_and_keep_the_query(): void
    {
        Question::factory()->count(12)
            ->sequence(fn ($s) => ['title' => "Laravel tip {$s->index}"])
            ->create();

        $this->search('Laravel')->assertOk()->assertSee('page=2', false);

        $this->get(route('search', ['q' => 'Laravel', 'page' => 2]))
            ->assertOk()
            ->assertSee('q=Laravel', false);
    }

    public function test_query_count_does_not_grow_with_results(): void
    {
        $this->seedMatches(2);
        $small = $this->queriesFor('Cache');

        $this->seedMatches(8);
        $large = $this->queriesFor('Cache');

        $this->assertSame($small, $large, "Queries grew from {$small} to {$large}: N+1 on search results.");
    }

    public function test_search_is_rate_limited(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->search('laravel')->assertOk();
        }

        $this->search('laravel')->assertStatus(429);
    }

    public function test_newest_first_on_the_fallback(): void
    {
        $this->skipOnMysql();

        $old = Question::factory()->create(['title' => 'Cache alpha']);
        $new = Question::factory()->create(['title' => 'Cache beta']);

        $this->search('Cache')->assertOk()->assertSeeInOrder([$new->title, $old->title]);
    }
}
