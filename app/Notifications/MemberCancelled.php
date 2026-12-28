<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\EventAttendee;
use App\Models\ProductionMember;
use App\Support\EventText;
use App\Support\NoticeText;

/**
 * For the director and the head of the department only: it tells why.
 */
class MemberCancelled extends Notice
{
    public function __construct(ProductionMember $member, public EventAttendee $attendee)
    {
        parent::__construct($member);
    }

    public function type(): NotificationType
    {
        return NotificationType::Cancellation;
    }

    public function text(): ?NoticeText
    {
        // Someone who came back on it, or a reader who lost the role.
        if (! $this->attendee->hasCancelled() || ! $this->member->canHandleCancellationsOf($this->attendee->member)) {
            return null;
        }

        $event = $this->attendee->event;

        return new NoticeText(
            __('mail.notice.cancelled', ['name' => $this->attendee->member->display_name]),
            [[
                'title' => EventText::moment($event->date, $this->attendee->call_time),
                'lines' => array_values(array_filter([EventText::what($event), $this->attendee->cancel_reason])),
            ]],
            __('mail.notice.to_cancellation'),
            route('productions.planning.cancellations', [$this->member->production, 'cancellation' => $this->attendee->id]),
        );
    }
}
