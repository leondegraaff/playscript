<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Support\Job;
use App\Support\NoticeText;

/**
 * To someone who asked to take part, and now does.
 */
class Admitted extends Notice
{
    public function type(): NotificationType
    {
        return NotificationType::Admitted;
    }

    public function text(): NoticeText
    {
        $production = $this->member->production;

        return new NoticeText(
            (string) __('mail.notice.admitted'),
            array_map(fn (string $label) => ['title' => $label, 'lines' => []], Job::labelsOf($this->member)),
            (string) __('mail.notice.to_production'),
            route('productions.show', $production),
        );
    }
}
