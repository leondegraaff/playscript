<?php

namespace App\Jobs;

use App\Actions\ReleaseMakeup;
use App\Models\MakeupPlan;
use App\Support\MakeupPlanner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Tells players once that their time in the chair changed, when nobody has
 * moved anything for a while.
 */
class SendMakeupChanges implements ShouldQueue
{
    use Queueable;

    public const QUIET_MINUTES = 5;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public MakeupPlan $plan, public int $changedAt)
    {
        $this->afterCommit()->delay(now()->addMinutes(self::QUIET_MINUTES));
    }

    public function handle(ReleaseMakeup $release): void
    {
        DB::transaction(function () use ($release): void {
            $production = $this->plan->event->production;
            $production->lock();

            // A later change brings a job of its own.
            if ($this->plan->refresh()->changed_at?->timestamp === $this->changedAt && $this->plan->event->canBeClocked()) {
                $release->tell($production, new MakeupPlanner($production, $this->plan->event));
            }
        });
    }
}
