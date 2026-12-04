<?php

namespace App\Support;

use Illuminate\Notifications\DatabaseNotification;

class InboxLink
{
    /** Single source of truth for where a notification points. Null means no destination. */
    public static function for(DatabaseNotification $notification): ?string
    {
        $data = $notification->data;

        if (isset($data['question_id'], $data['question_slug'])) {
            return route('questions.show', [
                'question' => $data['question_id'],
                'slug' => $data['question_slug'],
            ]);
        }

        return null;
    }
}