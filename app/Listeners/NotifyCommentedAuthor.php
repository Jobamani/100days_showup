<?php

namespace App\Listeners;

use App\Events\CommentCreated;
use App\Models\Answer;
use App\Models\Question;
use App\Notifications\QaCommentReceived;

class NotifyCommentedAuthor
{
    public function handle(CommentCreated $event): void
    {
        $comment = $event->comment;
        $target = $comment->commentable;

        // posts are handled by NotifyPostAuthor
        if (! $target instanceof Question && ! $target instanceof Answer) {
            return;
        }

        $owner = $target->user;

        if (! $owner || $owner->id === $comment->user_id || $owner->isBanned()) {
            return;
        }

        $owner->notify(new QaCommentReceived($comment));
    }
}