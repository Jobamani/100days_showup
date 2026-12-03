<?php

namespace App\Notifications;

use App\Models\Answer;
use Illuminate\Notifications\Notification;

class YourAnswerWasAccepted extends Notification
{
    public function __construct(public Answer $answer) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $question = $this->answer->question;

        return [
            'type' => 'answer.accepted',
            'answer_id' => $this->answer->id,
            'question_id' => $question->id,
            'question_title' => $question->title,
            'question_slug' => $question->slug,
            'actor_id' => $question->user_id,
            'actor_name' => $question->user->name,
        ];
    }
}