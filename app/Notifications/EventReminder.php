<?php

namespace App\Notifications;

use App\Enums\NotificationType;

class EventReminder extends OwnEvents
{
    public function type(): NotificationType
    {
        return NotificationType::Reminder;
    }

    protected function subject(int $count): string
    {
        return trans_choice('mail.notice.reminder', $count);
    }
}
