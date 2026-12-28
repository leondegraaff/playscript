<?php

namespace App\Notifications;

use App\Enums\NotificationType;

class WorkDue extends OwnWork
{
    public function type(): NotificationType
    {
        return NotificationType::WorkDue;
    }

    protected function subject(int $count): string
    {
        return trans_choice('mail.notice.work_due', $count);
    }
}
