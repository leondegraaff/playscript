<?php

namespace App\Console\Commands;

use App\Enums\AttendeeResponse;
use App\Enums\EventStatus;
use App\Models\EventAttendee;
use App\Models\ProductionMember;
use App\Notifications\EventReminder;
use App\Support\LocalClock;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('planning:remind')]
#[Description('Reminds everyone of the events of tomorrow')]
class RemindOfEvents extends Command
{
    public function handle(): void
    {
        $rows = EventAttendee::query()
            ->where('response', '!=', AttendeeResponse::Cancelled)
            ->whereHas('event', fn ($query) => $query
                ->where('status', EventStatus::Published)
                ->where('date', LocalClock::now()->addDay()->toDateString()))
            ->get(['event_id', 'production_member_id'])
            ->groupBy('production_member_id');

        ProductionMember::query()
            ->whereKey($rows->keys())
            ->with('user')
            ->get()
            ->each(fn (ProductionMember $member) => (new EventReminder($member, array_values($rows[$member->id]->pluck('event_id')->all())))->send());
    }
}
