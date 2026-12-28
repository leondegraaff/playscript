<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\MakeupPlan;
use App\Models\MakeupSlot;
use App\Models\ProductionMember;
use App\Support\EventText;
use App\Support\NoticeText;

/**
 * When someone is expected in the chair.
 */
class MakeupReleased extends Notice
{
    /**
     * @param  string|null  $before  what they were told earlier
     */
    public function __construct(ProductionMember $member, public MakeupPlan $plan, public ?string $before = null)
    {
        parent::__construct($member);
    }

    public function type(): NotificationType
    {
        return NotificationType::MakeupReleased;
    }

    public function text(): ?NoticeText
    {
        /** @var MakeupSlot|null $slot */
        $slot = $this->plan->slots()->where('production_member_id', $this->member->id)->first();
        $event = $this->plan->event;

        // Moved or left out since; then there is another message, or none.
        if ($slot === null || $slot->told_time === null || ! $event->isPublished()) {
            return null;
        }

        return new NoticeText(
            (string) __($this->before === null ? 'mail.notice.makeup' : 'mail.notice.makeup_changed'),
            [[
                'title' => EventText::moment($event->date, $slot->told_time),
                'lines' => array_values(array_filter([
                    (string) __('mail.notice.makeup_chair', ['chair' => $slot->chair, 'minutes' => $slot->duration_minutes]),
                    $this->before === null ? null : (string) __('mail.notice.makeup_was', ['time' => $this->before]),
                    (string) __('mail.notice.starts', ['time' => $event->start_time]),
                ])),
            ]],
            (string) __('mail.notice.to_makeup'),
            route('productions.makeup.index', [$this->member->production, 'event' => $event->id]),
        );
    }
}
