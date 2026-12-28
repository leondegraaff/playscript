<?php

namespace App\Jobs;

use App\Models\EventChange;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Notifications\ScheduleChanged;
use App\Support\ChangeDigest;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Tells everyone once what changed, when the director has stopped changing
 * things for a while.
 */
class SendScheduleChanges implements ShouldQueue
{
    use Queueable;

    public const QUIET_MINUTES = 5;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Production $production, public int $lastChangeId)
    {
        $this->afterCommit()->delay(now()->addMinutes(self::QUIET_MINUTES));
    }

    public function handle(): void
    {
        DB::transaction(function (): void {
            $this->production->lock();
            $open = EventChange::query()->where('production_id', $this->production->id)->whereNull('notified_at');

            // A later change brings a job of its own.
            if ((clone $open)->max('id') > $this->lastChangeId) {
                return;
            }

            $changes = $open->orderBy('id')->get();
            EventChange::query()->whereKey($changes->pluck('id'))->update(['notified_at' => now()]);
            $members = ProductionMember::query()->whereKey($changes->pluck('production_member_id'))->with('user')->get();

            foreach ($members as $member) {
                $digest = ChangeDigest::of($changes->where('production_member_id', $member->id)->values());

                if ($digest !== []) {
                    (new ScheduleChanged($member, $digest))->send();
                }
            }
        });
    }
}
