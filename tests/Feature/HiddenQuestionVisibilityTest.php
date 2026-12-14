<?php

namespace Tests\Feature;

use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HiddenQuestionVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_hidden_question_does_not_reveal_slug_to_guests(): void
    {
        $question = Question::factory()->create(['hidden_at' => now()]);

        $response = $this->get("/questions/{$question->id}/wrong-slug");

        $response->assertOk();
        $response->assertDontSee($question->title);
        $this->assertNull($response->headers->get('Location'));
    }
}