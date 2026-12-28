<?php

namespace App\Console\Commands;

use App\Contracts\Workable;
use App\Enums\StatusGroup;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Notifications\WorkDue;
use App\Support\DepartmentWork;
use App\Support\LocalClock;
use App\Support\WorkLink;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

/**
 * One message a day, about what has to be done tomorrow and what became late
 * today.
 */
#[Signature('work:remind')]
#[Description('Reminds everyone of their deadlines')]
class RemindOfWork extends Command
{
    public function handle(): void
    {
        $dates = [LocalClock::now()->addDay()->toDateString(), LocalClock::now()->subDay()->toDateString()];

        foreach (Production::query()->whereNull('closed_at')->get() as $production) {
            $work = DepartmentWork::of($production)
                ->filter(fn (Workable&Model $work) => $work->getAttribute('owner_member_id') !== null
                    && in_array($work->getAttribute('due_date'), $dates, true)
                    && $work->statusGroup() !== StatusGroup::Done
                    && ! $work->isOrphaned())
                ->groupBy(fn (Workable&Model $work): int => (int) $work->getAttribute('owner_member_id'));

            ProductionMember::query()
                ->whereKey($work->keys())
                ->with('user')
                ->get()
                ->each(fn (ProductionMember $member) => (new WorkDue($member, array_values($work[$member->id]->map(WorkLink::key(...))->all())))->send());
        }
    }
}
