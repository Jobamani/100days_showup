<?php

namespace App\Listeners;

use App\Events\AnswerAccepted;
use App\Notifications\YourAnswerWasAccepted;

class NotifyAnswerAuthorOfAcceptance
{
    public function handle(AnswerAccepted $event): void
    {
        $answer = $event->answer->loadMissing('question.user', 'user');
        $author = $answer->user;

        if (! $author || $author->id === $answer->question->user_id || $author->isBanned()) {
            return;
        }

        $alreadyNotified = $author->notifications()
            ->where('type', YourAnswerWasAccepted::class)
            ->where('data->answer_id', $answer->id)
            ->exists();

        if ($alreadyNotified) {
            return;
        }

        $author->notify(new YourAnswerWasAccepted($answer));
    }
}