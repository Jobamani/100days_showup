<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use App\Notifications\NewAnswerOnYourQuestion;
use App\Notifications\QaCommentReceived;
use App\Notifications\YourAnswerWasAccepted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QaNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function notesFor(User $user, string $class)
    {
        return $user->notifications()->where('type', $class)->get();
    }

    private function answerBy(User $author, Question $question): Answer
    {
        return Answer::factory()->for($question)->for($author)->create();
    }

    private function answerBody(): string
    {
        return 'This is a helpful answer with enough words to pass validation.';
    }

    public function test_answering_notifies_the_question_author(): void
    {
        $asker = User::factory()->create();
        $answerer = User::factory()->create(['name' => 'Helpful Hana']);
        $question = Question::factory()->for($asker)->create(['title' => 'How do queues retry?']);

        $this->actingAs($answerer)
            ->post(route('questions.answers.store', $question), ['body' => $this->answerBody()])
            ->assertRedirect();

        $notes = $this->notesFor($asker, NewAnswerOnYourQuestion::class);

        $this->assertCount(1, $notes);
        $this->assertSame('answer.created', $notes[0]->data['type']);
        $this->assertSame($question->id, $notes[0]->data['question_id']);
        $this->assertSame('Helpful Hana', $notes[0]->data['actor_name']);
        $this->assertNull($notes[0]->read_at);
    }

    public function test_answering_your_own_question_does_not_notify(): void
    {
        $asker = User::factory()->create();
        $question = Question::factory()->for($asker)->create();

        $this->actingAs($asker)
            ->post(route('questions.answers.store', $question), ['body' => $this->answerBody()])
            ->assertRedirect();

        $this->assertCount(0, $asker->notifications);
    }

    public function test_banned_authors_are_not_notified(): void
    {
        $asker = User::factory()->create();
        $asker->forceFill(['banned_at' => now()])->save();
        $question = Question::factory()->for($asker)->create();

        $this->actingAs(User::factory()->create())
            ->post(route('questions.answers.store', $question), ['body' => $this->answerBody()])
            ->assertRedirect();

        $this->assertCount(0, $asker->notifications);
    }

    public function test_commenting_on_a_question_notifies_its_author(): void
    {
        $asker = User::factory()->create();
        $question = Question::factory()->for($asker)->create();

        $this->actingAs(User::factory()->create(['name' => 'Kind Kofi']))
            ->post(route('questions.comments.store', $question), ['comment' => 'Nice question, thanks'])
            ->assertRedirect();

        $notes = $this->notesFor($asker, QaCommentReceived::class);

        $this->assertCount(1, $notes);
        $this->assertSame('comment.created', $notes[0]->data['type']);
        $this->assertSame('question', $notes[0]->data['target']);
        $this->assertSame($question->id, $notes[0]->data['question_id']);
        $this->assertSame('Kind Kofi', $notes[0]->data['actor_name']);
    }

    public function test_commenting_on_an_answer_notifies_only_the_answer_author(): void
    {
        $asker = User::factory()->create();
        $answerer = User::factory()->create();
        $question = Question::factory()->for($asker)->create();
        $answer = $this->answerBy($answerer, $question);

        $this->actingAs(User::factory()->create())
            ->post(route('answers.comments.store', $answer), ['comment' => 'Great answer, thanks'])
            ->assertRedirect();

        $notes = $this->notesFor($answerer, QaCommentReceived::class);

        $this->assertCount(1, $notes);
        $this->assertSame('answer', $notes[0]->data['target']);
        $this->assertSame($answer->id, $notes[0]->data['answer_id']);
        $this->assertCount(0, $this->notesFor($asker, QaCommentReceived::class));
    }

    public function test_commenting_on_your_own_content_does_not_notify(): void
    {
        $asker = User::factory()->create();
        $answerer = User::factory()->create();
        $question = Question::factory()->for($asker)->create();
        $answer = $this->answerBy($answerer, $question);

        $this->actingAs($asker)
            ->post(route('questions.comments.store', $question), ['comment' => 'Adding some detail']);
        $this->actingAs($answerer)
            ->post(route('answers.comments.store', $answer), ['comment' => 'Adding some detail']);

        $this->assertCount(0, $this->notesFor($asker, QaCommentReceived::class));
        $this->assertCount(0, $this->notesFor($answerer, QaCommentReceived::class));
    }

    public function test_accepting_an_answer_notifies_its_author(): void
    {
        $asker = User::factory()->create(['name' => 'Asker Ana']);
        $answerer = User::factory()->create();
        $question = Question::factory()->for($asker)->create();
        $answer = $this->answerBy($answerer, $question);

        $this->actingAs($asker)->post(route('answers.accept', $answer));

        $notes = $this->notesFor($answerer, YourAnswerWasAccepted::class);

        $this->assertCount(1, $notes);
        $this->assertSame('answer.accepted', $notes[0]->data['type']);
        $this->assertSame($answer->id, $notes[0]->data['answer_id']);
        $this->assertSame('Asker Ana', $notes[0]->data['actor_name']);
    }

    public function test_accepting_your_own_answer_does_not_notify(): void
    {
        $asker = User::factory()->create();
        $question = Question::factory()->for($asker)->create();
        $answer = $this->answerBy($asker, $question);

        $this->actingAs($asker)->post(route('answers.accept', $answer));

        $this->assertCount(0, $this->notesFor($asker, YourAnswerWasAccepted::class));
    }

    public function test_toggling_acceptance_never_notifies_twice(): void
    {
        $asker = User::factory()->create();
        $answerer = User::factory()->create();
        $question = Question::factory()->for($asker)->create();
        $answer = $this->answerBy($answerer, $question);

        $this->actingAs($asker)->post(route('answers.accept', $answer));
        $this->assertCount(1, $this->notesFor($answerer, YourAnswerWasAccepted::class));

        $this->actingAs($asker)->post(route('answers.accept', $answer)); // un-accept
        $this->assertNull($question->fresh()->accepted_answer_id);
        $this->assertCount(1, $this->notesFor($answerer, YourAnswerWasAccepted::class));

        $this->actingAs($asker)->post(route('answers.accept', $answer)); // accept again
        $this->assertSame($answer->id, $question->fresh()->accepted_answer_id);
        $this->assertCount(1, $this->notesFor($answerer, YourAnswerWasAccepted::class));
    }

    public function test_payloads_never_store_user_content(): void
    {
        $asker = User::factory()->create();
        $answerer = User::factory()->create();
        $question = Question::factory()->for($asker)->create();

        $this->actingAs($answerer)
            ->post(route('questions.answers.store', $question), ['body' => $this->answerBody()]);
        $this->actingAs($answerer)
            ->post(route('questions.comments.store', $question), ['comment' => 'A comment with words']);

        foreach ($asker->notifications as $note) {
            $this->assertArrayNotHasKey('body', $note->data);
            $this->assertArrayNotHasKey('comment', $note->data);
            $this->assertStringNotContainsString('A comment with words', json_encode($note->data));
            $this->assertStringNotContainsString($this->answerBody(), json_encode($note->data));
        }

        $this->assertGreaterThanOrEqual(2, $asker->notifications->count());
    }
}