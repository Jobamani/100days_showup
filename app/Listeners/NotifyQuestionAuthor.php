<?php

namespace App\Listeners;

use App\Events\AnswerCreated;
use App\Notifications\NewAnswerOnYourQuestion;

class NotifyQuestionAuthor
{
    public function handle(AnswerCreated $event): void
    {
        $answer = $event->answer->loadMissing('question.user', 'user');
        $author = $answer->question->user;

        if (! $author || $author->id === $answer->user_id || $author->isBanned()) {
            return;
        }

        $author->notify(new NewAnswerOnYourQuestion($answer));
    }
}