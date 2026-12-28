<?php

namespace App\Jobs;

use App\Models\IdeaReply;
use App\Models\ProductionMember;
use App\Notifications\IdeaReplied;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Tells someone once which replies came in the last while, on the own ideas
 * and where they replied before.
 */
class SendIdeaReplies implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public const WAIT_MINUTES = 10;

    public bool $deleteWhenMissingModels = true;

    public int $uniqueFor = 3600;

    public function __construct(public ProductionMember $member, public CarbonImmutable $since)
    {
        $this->afterCommit()->delay(now()->addMinutes(self::WAIT_MINUTES));
    }

    public function uniqueId(): string
    {
        return (string) $this->member->id;
    }

    /**
     * For the maker of the idea and everyone who replied to it before.
     */
    public static function after(IdeaReply $reply): void
    {
        $idea = $reply->idea;

        ProductionMember::query()
            ->whereKey($idea->replies()->pluck('production_member_id')->push($idea->created_by)->filter()->unique())
            ->whereKeyNot($reply->production_member_id)
            ->get()
            ->each(fn (ProductionMember $member) => self::dispatch($member, CarbonImmutable::instance($reply->created_at ?? now())));
    }

    public function handle(): void
    {
        $ids = IdeaReply::query()
            ->with('idea.replies')
            ->whereRelation('idea', 'production_id', $this->member->production_id)
            ->where('created_at', '>=', $this->since)
            ->orderBy('id')
            ->get()
            ->filter(fn (IdeaReply $reply) => $this->concerns($reply))
            ->pluck('id');

        if ($ids->isNotEmpty()) {
            (new IdeaReplied($this->member, array_values($ids->all())))->send();
        }
    }

    private function concerns(IdeaReply $reply): bool
    {
        return $reply->production_member_id !== $this->member->id
            && ($reply->idea->created_by === $this->member->id
                || $reply->idea->replies->contains(fn (IdeaReply $earlier) => $earlier->id < $reply->id && $earlier->production_member_id === $this->member->id));
    }
}
