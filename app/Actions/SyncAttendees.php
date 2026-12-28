<?php

namespace App\Actions;

use App\Models\Event;
use App\Models\Production;
use App\Support\AttendeeCalculator;
use App\Support\LocalClock;
use Illuminate\Support\Facades\DB;

/**
 * Brings the list of an event in line with its scenes and groups. Whoever
 * stays called keeps their response.
 */
class SyncAttendees
{
    public function __construct(private readonly TrackEventChanges $changes) {}

    public function handle(Event $event, ?AttendeeCalculator $calculator = null): void
    {
        $calculator ??= AttendeeCalculator::of($event->production);
        $called = $calculator->for($event->unsetRelations());

        foreach ($event->attendees()->get() as $attendee) {
            $now = $called[$attendee->production_member_id] ?? null;
            unset($called[$attendee->production_member_id]);

            if ($now !== null && $attendee->source->isDerived()) {
                $attendee->update($now);
            } elseif ($now === null && $attendee->source->isDerived()) {
                $attendee->delete();
            } elseif ($attendee->part_of_day !== null) {
                $attendee->update(['call_time' => $attendee->part_of_day->startsAt($event)]);
            }
        }

        foreach ($called as $memberId => $now) {
            $event->attendees()->create(['production_member_id' => $memberId, ...$now]);
        }

        ReleaseMakeup::changed($event);
    }

    /**
     * After a change in the cast or the members.
     */
    public function upcoming(Production $production): void
    {
        DB::transaction(function () use ($production): void {
            $calculator = AttendeeCalculator::of($production);

            foreach ($production->events()->where('date', '>=', LocalClock::today())->get() as $event) {
                $event->setRelation('production', $production);
                $this->changes->during($event, fn () => $this->handle($event, $calculator));
            }
        });
    }
}
