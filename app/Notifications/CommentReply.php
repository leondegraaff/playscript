<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\Comment;
use App\Models\ProductionMember;
use App\Support\NoticeText;

class CommentReply extends Notice
{
    public function __construct(ProductionMember $member, public Comment $comment)
    {
        parent::__construct($member);
    }

    public function type(): NotificationType
    {
        return NotificationType::CommentReply;
    }

    public function text(): NoticeText
    {
        $scene = $this->comment->scene;

        return new NoticeText(
            __('mail.notice.comment_reply', ['name' => $this->comment->author]),
            [[
                'title' => (string) __('print.scene', ['number' => $scene->number]),
                'lines' => [$this->comment->body],
            ]],
            __('mail.notice.to_scene'),
            route('productions.scenes.show', [$this->member->production, $scene]),
        );
    }
}
