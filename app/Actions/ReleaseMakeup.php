<?php

namespace App\Actions;

use App\Jobs\SendMakeupChanges;
use App\Models\Event;
use App\Models\MakeupPlan;
use App\Models\Production;
use App\Models\User;
use App\Notifications\MakeupReleased;
use App\Support\LocalClock;
use App\Support\MakeupPlanner;
use App\Support\MakeupTimes;

/**
 * Tells the players when they are expected in the chair, and again when that
 * changes.
 */
class ReleaseMakeup
{
    public function handle(Production $production, MakeupPlanner $planner, ?User $by): void
    {
        $planner->plan->released_at ??= now();
        $this->tell($production, $planner, $by);
    }

    /** Something changed that may move someone's time. */
    public static function changed(Event $event): void
    {
        $plan = MakeupPlan::query()->where('event_id', $event->id)->whereNotNull('released_at')->first();

        // One for everything that happens at once.
        if ($plan !== null && $plan->changed_at?->timestamp !== now()->timestamp) {
            $plan->update(['changed_at' => now()]);
            SendMakeupChanges::dispatch($plan, (int) now()->timestamp);
        }
    }

    /** Only those whose time is not what they were told. */
    public function tell(Production $production, MakeupPlanner $planner, ?User $by = null): void
    {
        $starts = (new MakeupTimes($production, $planner))->starts();
        $told = [];

        foreach ($planner->slots as $slot) {
            $time = $starts[$slot->production_member_id];

            if ($slot->told_time !== $time) {
                $told[$slot->production_member_id] = $slot->told_time;
                $slot->told_time = $time;
            }
        }

        $planner->save();

        if ($planner->event->date < LocalClock::today()) {
            return;
        }

        $members = $production->members()->whereKey(array_keys($told))->whereNotNull('user_id')->with('user')->get();

        foreach ($members as $member) {
            // Whoever does it knows.
            if ($by === null || $member->user_id !== $by->id) {
                (new MakeupReleased($member, $planner->plan, $told[$member->id]))->send();
            }
        }
    }
}
