<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Notifications\Events\NotificationSent;

class ForgetUnreadInboxCount
{
    public function handle(NotificationSent $event): void
    {
        if ($event->notifiable instanceof User) {
            $event->notifiable->forgetUnreadInboxCount();
        }
    }
}