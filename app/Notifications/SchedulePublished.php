<?php

namespace App\Notifications;

use App\Enums\NotificationType;

class SchedulePublished extends OwnEvents
{
    public function type(): NotificationType
    {
        return NotificationType::SchedulePublished;
    }

    protected function subject(int $count): string
    {
        return trans_choice('mail.notice.published', $count);
    }
}
