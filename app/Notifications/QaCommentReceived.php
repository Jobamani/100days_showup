<?php

namespace App\Notifications;

use App\Models\Answer;
use App\Models\Comment;
use Illuminate\Notifications\Notification;

class QaCommentReceived extends Notification
{
    public function __construct(public Comment $comment) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $target = $this->comment->commentable;
        $isAnswer = $target instanceof Answer;
        $question = $isAnswer ? $target->question : $target;

        return [
            'type' => 'comment.created',
            'comment_id' => $this->comment->id,
            'target' => $isAnswer ? 'answer' : 'question',
            'answer_id' => $isAnswer ? $target->id : null,
            'question_id' => $question->id,
            'question_title' => $question->title,
            'question_slug' => $question->slug,
            'actor_id' => $this->comment->user_id,
            'actor_name' => $this->comment->user->name,
        ];
    }
}