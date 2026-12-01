<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Tag;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class TagPageTest extends TestCase
{
    use RefreshDatabase;

    private function tag(string $name = 'Caching'): Tag
    {
        return Tag::forceCreate(['name' => $name, 'slug' => Str::slug($name)]);
    }

    private function question(Tag $tag, string $title): Question
    {
        $question = Question::factory()->create(['title' => $title]);
        $question->tags()->attach($tag);

        return $question;
    }

    private function vote(Question $question): void
    {
        Vote::forceCreate([
            'user_id' => User::factory()->create()->id,
            'votable_type' => 'question',
            'votable_id' => $question->id,
            'value' => 1,
        ]);
    }

    private function page(Tag $tag, array $query = [])
    {
        return $this->get(route('tags.show', ['tag' => $tag->slug] + $query));
    }

    private function skipOnMysql(): void
    {
        if (DB::getDriverName() === 'mysql') {
            $this->markTestSkipped('Covers the LIKE fallback used outside MySQL.');
        }
    }

    private function seedTagged(Tag $tag, int $count): void
    {
        Question::factory()->count($count)
            ->sequence(fn ($s) => ['title' => "Tagged tip {$s->index} ".uniqid()])
            ->create()
            ->each(function (Question $question) use ($tag) {
                $extra = Tag::forceCreate(['name' => 'extra-'.$question->id, 'slug' => 'extra-'.$question->id]);
                $question->tags()->attach([$tag->id, $extra->id]);
                Answer::factory()->for($question)->create();
            });
    }

    private function queriesFor(Tag $tag): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->page($tag)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_guests_see_only_the_questions_of_that_tag(): void
    {
        $caching = $this->tag('Caching');
        $routing = $this->tag('Routing');
        $in = $this->question($caching, 'Why is my cache stale?');
        $out = $this->question($routing, 'How do route groups work?');

        $this->page($caching)->assertOk()
            ->assertSee($in->title)
            ->assertDontSee($out->title);
    }

    public function test_unknown_tag_returns_404(): void
    {
        $this->get('/tags/does-not-exist')->assertNotFound();
    }

    public function test_tag_without_questions_shows_an_empty_state(): void
    {
        $this->page($this->tag())->assertOk()->assertSee('No questions');
    }

    public function test_default_order_is_newest_first(): void
    {
        $tag = $this->tag();
        $old = $this->question($tag, 'Older question here');
        $new = $this->question($tag, 'Newer question here');

        $this->page($tag)->assertOk()->assertSeeInOrder([$new->title, $old->title]);
    }

    public function test_sort_by_votes_orders_by_score(): void
    {
        $tag = $this->tag();
        $low = $this->question($tag, 'Zero votes question');
        $high = $this->question($tag, 'Two votes question');
        $mid = $this->question($tag, 'One vote question');

        $this->vote($high);
        $this->vote($high);
        $this->vote($mid);

        $this->page($tag, ['sort' => 'votes'])->assertOk()
            ->assertSeeInOrder([$high->title, $mid->title, $low->title]);

        // same data, default sort: newest first, so the order differs
        $this->page($tag)->assertOk()
            ->assertSeeInOrder([$mid->title, $high->title, $low->title]);
    }

    public function test_invalid_sort_falls_back_to_newest(): void
    {
        $tag = $this->tag();
        $old = $this->question($tag, 'Older question here');
        $new = $this->question($tag, 'Newer question here');

        $this->page($tag, ['sort' => 'bogus; DROP TABLE questions'])->assertOk()
            ->assertSeeInOrder([$new->title, $old->title]);

        $this->get('/tags/'.$tag->slug.'?sort[]=x')->assertOk();
    }

    public function test_search_term_filters_within_the_tag(): void
    {
        $this->skipOnMysql();

        $tag = $this->tag('Caching');
        $hit = $this->question($tag, 'Cookie handling question');
        $miss = $this->question($tag, 'Routing basics question');
        $outside = $this->question($this->tag('Other'), 'Cookie outside the tag');

        $this->page($tag, ['q' => 'cookie'])->assertOk()
            ->assertSee($hit->title)
            ->assertDontSee($miss->title)
            ->assertDontSee($outside->title);
    }

    public function test_short_search_term_shows_an_error_but_keeps_the_list(): void
    {
        $tag = $this->tag();
        $question = $this->question($tag, 'Still listed question');

        $this->page($tag, ['q' => 'ab'])->assertOk()
            ->assertSee('at least 3 characters')
            ->assertSee($question->title);
    }

    public function test_tag_name_is_escaped(): void
    {
        $tag = Tag::forceCreate(['name' => '<b>bold</b>', 'slug' => 'bold']);

        $this->page($tag)->assertOk()
            ->assertSee(e('<b>bold</b>'), false)
            ->assertDontSee('<b>bold</b>', false);
    }

    public function test_pagination_keeps_sort_and_search(): void
    {
        $tag = $this->tag();
        Question::factory()->count(12)->create()->each(fn ($q) => $q->tags()->attach($tag));

        $this->page($tag, ['sort' => 'votes'])->assertOk()
            ->assertSee('sort=votes&amp;page=2', false);
    }

    public function test_query_count_does_not_grow_with_results(): void
    {
        $tag = $this->tag();

        $this->seedTagged($tag, 2);
        $small = $this->queriesFor($tag);

        $this->seedTagged($tag, 8);
        $large = $this->queriesFor($tag);

        $this->assertSame($small, $large, "Queries grew from {$small} to {$large}: N+1 on the tag page.");
    }

    public function test_tag_pills_on_a_question_page_link_to_the_tag_page(): void
    {
        $tag = $this->tag();
        $question = $this->question($tag, 'Pill link question');

        $this->get(route('questions.show', [$question, $question->slug]))->assertOk()
            ->assertSee(route('tags.show', ['tag' => $tag->slug]), false);
    }

    public function test_tag_pills_in_search_results_link_to_the_tag_page(): void
    {
        $tag = $this->tag();
        $this->question($tag, 'Pill search question');

        $this->get(route('search', ['q' => 'Pill search']))->assertOk()
            ->assertSee(route('tags.show', ['tag' => $tag->slug]), false);
    }
}