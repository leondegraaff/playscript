<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\ProductionMember;
use App\Models\Revision;
use App\Models\User;
use App\Support\NoticeText;

class ScriptUpdated extends Notice
{
    /**
     * @param  list<string>  $told  the channels where another message says it already
     */
    public function __construct(ProductionMember $member, public Revision $revision, public array $told = [])
    {
        parent::__construct($member);
    }

    public function via(User $user): array
    {
        return array_values(array_diff(parent::via($user), $this->told));
    }

    public function type(): NotificationType
    {
        return NotificationType::ScriptUpdated;
    }

    public function text(): NoticeText
    {
        return new NoticeText(
            __('mail.notice.script_updated'),
            [[
                'title' => (string) __('print.revision', ['number' => $this->revision->number]),
                'lines' => [$this->revision->summary, $this->revision->author],
            ]],
            __('mail.notice.to_script'),
            route('productions.script', $this->member->production),
        );
    }
}
