<?php

namespace App\Actions;

use App\Enums\EventKind;
use App\Enums\SlotAssignment;
use App\Models\Event;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\User;
use App\Notifications\SchedulePublished;
use App\Support\GroupResolver;
use App\Support\Invitees;
use App\Support\LocalClock;
use Illuminate\Support\Collection;

/**
 * One message for everyone who is called, or may take a place, however many
 * events were published at once.
 */
class AnnounceEvents
{
    /**
     * @param  Collection<int, Event>  $events  just published
     * @param  User|null  $publisher  who knows already
     */
    public function handle(Production $production, Collection $events, ?User $publisher): void
    {
        $groups = new GroupResolver($production);
        $found = [];

        foreach ($events->where('date', '>=', LocalClock::today()) as $event) {
            $memberIds = $event->attendees()->pluck('production_member_id');

            if ($event->kind === EventKind::BuildDay || $event->slot_assignment === SlotAssignment::Self) {
                $memberIds = $memberIds->merge(Invitees::of($event, $groups)->pluck('id'));
            }

            foreach ($memberIds->unique() as $id) {
                $found[$id][] = $event->id;
            }
        }

        ProductionMember::query()
            ->whereKey(array_keys($found))
            ->whereNotNull('user_id')
            ->when($publisher !== null, fn ($query) => $query->where('user_id', '!=', $publisher?->id))
            ->with('user')
            ->get()
            ->each(fn (ProductionMember $member) => (new SchedulePublished($member, $found[$member->id]))->send());
    }
}
