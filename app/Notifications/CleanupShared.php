<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\CleanupJob;
use App\Models\Event;
use App\Models\ProductionMember;
use App\Support\CleanupList;
use App\Support\EventText;
use App\Support\NoticeText;

/**
 * What someone cleans up after this evening.
 */
class CleanupShared extends Notice
{
    public function __construct(ProductionMember $member, public Event $event)
    {
        parent::__construct($member);
    }

    public function type(): NotificationType
    {
        return NotificationType::CleanupShared;
    }

    public function text(): ?NoticeText
    {
        if (! CleanupList::isShared($this->event)) {
            return null;
        }

        $jobs = $this->event->cleanupJobs()->whereRelation('members', 'production_members.id', $this->member->id)->get();
        $items = array_values($jobs->map(fn (CleanupJob $job) => [
            'title' => $job->title,
            'lines' => array_values(array_filter([$job->destination, $job->extra])),
        ])->all());

        return new NoticeText(
            (string) __('mail.notice.cleanup', ['date' => EventText::day($this->event->date)]),
            $items === [] ? [['title' => (string) __('mail.notice.cleanup_none'), 'lines' => [(string) __('mail.notice.cleanup_help')]]] : $items,
            (string) __('mail.notice.to_cleanup'),
            route('productions.cleanup.show', [$this->member->production, $this->event]),
        );
    }
}
