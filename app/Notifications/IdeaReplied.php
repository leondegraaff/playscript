<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\Idea;
use App\Models\IdeaReply;
use App\Models\ProductionMember;
use App\Support\NoticeText;
use Illuminate\Support\Str;

class IdeaReplied extends Notice
{
    /**
     * @param  list<int>  $replyIds
     */
    public function __construct(ProductionMember $member, public array $replyIds)
    {
        parent::__construct($member);
    }

    public function type(): NotificationType
    {
        return NotificationType::CommentReply;
    }

    public function text(): ?NoticeText
    {
        // Who stopped writing since then may not know of the ideas any more.
        if (! $this->member->role->canEditScript()) {
            return null;
        }

        $byIdea = IdeaReply::query()->with('idea')->whereKey($this->replyIds)->orderBy('id')->get()->groupBy('idea_id');
        $first = $byIdea->first()?->first()?->idea;

        return $first === null ? null : new NoticeText(
            trans_choice('mail.notice.idea_reply', $byIdea->flatten()->count()),
            array_values($byIdea->map(fn ($replies) => [
                'title' => $this->nameOf($replies->firstOrFail()->idea),
                'lines' => array_values($replies->map(fn (IdeaReply $reply) => "{$reply->author}: {$reply->body}")->all()),
            ])->all()),
            __('mail.notice.to_ideas'),
            route('productions.ideas.index', $this->member->production)."#idea-{$first->id}",
        );
    }

    /**
     * Whoever looks along has not heard of the plans yet.
     */
    public function pushBody(NoticeText $text): string
    {
        return $this->member->production->name;
    }

    private function nameOf(Idea $idea): string
    {
        return Str::limit(Str::before($idea->text ?? $idea->url ?? (string) __('mail.notice.idea_photo'), "\n"), 60);
    }
}
