<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\ProductionMember;
use App\Support\NoticeText;

/**
 * What the confirmed casting means for one player.
 */
class CastingChanged extends Notice
{
    /**
     * @param  list<string>  $gained  names of roles
     * @param  list<string>  $lost
     */
    public function __construct(ProductionMember $member, public array $gained, public array $lost)
    {
        parent::__construct($member);
    }

    public function type(): NotificationType
    {
        return NotificationType::CastingChanged;
    }

    public function text(): NoticeText
    {
        $item = fn (string $key) => fn (string $role) => ['title' => $role, 'lines' => [(string) __("mail.notice.{$key}")]];

        return new NoticeText(
            (string) __('mail.notice.casting'),
            [...array_map($item('role_gained'), $this->gained), ...array_map($item('role_lost'), $this->lost)],
            (string) __('mail.notice.to_script'),
            route('productions.script', $this->member->production),
        );
    }
}
