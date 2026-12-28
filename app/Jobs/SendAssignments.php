<?php

namespace App\Jobs;

use App\Models\ProductionMember;
use App\Models\WorkAssignment;
use App\Notifications\WorkAssigned;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Tells someone once what they were given, when nothing was added for a while.
 */
class SendAssignments implements ShouldQueue
{
    use Queueable;

    public const QUIET_MINUTES = 5;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public ProductionMember $member, public int $lastId)
    {
        $this->afterCommit()->delay(now()->addMinutes(self::QUIET_MINUTES));
    }

    public function handle(): void
    {
        DB::transaction(function (): void {
            $this->member->production->lock();
            $open = WorkAssignment::query()->where('production_member_id', $this->member->id)->orderBy('id')->get();

            // Something later brings a job of its own.
            if ($open->isEmpty() || $open->max('id') > $this->lastId) {
                return;
            }

            WorkAssignment::query()->whereKey($open->modelKeys())->delete();
            (new WorkAssigned($this->member, array_values($open
                ->map(fn (WorkAssignment $row) => "{$row->work_type}:{$row->work_id}")
                ->unique()
                ->all())))->send();
        });
    }
}
