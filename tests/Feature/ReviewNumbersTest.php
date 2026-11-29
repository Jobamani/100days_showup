<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Comment;
use App\Models\Question;
use App\Support\Markdown;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReviewNumbersTest extends TestCase
{
    use RefreshDatabase;

    public function test_numbers(): void
    {
        $question = Question::factory()->create();
        $answers = Answer::factory()->count(30)->for($question)->create();
        foreach ($answers as $answer) {
            Comment::factory()->count(3)->for($answer, 'commentable')->create();
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('questions.show', [$question, $question->slug]))->assertOk();
        fwrite(STDERR, "\nqueries on a page with 30 answers and 90 comments: ".count(DB::getQueryLog())."\n");

        $body = str_repeat("Some **bold** text with `code` and a [link](https://example.com).\n\n", 20);
        $short = 'Just **one** line.';
        $start = microtime(true);
        for ($i = 0; $i < 100; $i++) {
            Markdown::render($short);
        }
        fwrite(STDERR, sprintf("markdown short body: %.2f ms each\n", (microtime(true) - $start) * 10));
    }
}