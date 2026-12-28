<?php

namespace App\Notifications;

use App\Enums\NotificationType;

class WorkAssigned extends OwnWork
{
    public function type(): NotificationType
    {
        return NotificationType::WorkAssigned;
    }

    protected function subject(int $count): string
    {
        return trans_choice('mail.notice.work_assigned', $count);
    }
}
