<?php

namespace App\Actions;

use App\Enums\AttendeeResponse;
use App\Enums\AttendeeSource;
use App\Enums\DayPart;
use App\Models\Event;
use App\Models\ProductionMember;
use App\Support\LocalClock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Helping on a build day: as long as there is room and the list is open.
 */
class SignUp
{
    public function handle(Event $event, ProductionMember $member, DayPart $part): void
    {
        DB::transaction(function () use ($event, $member, $part): void {
            // One at a time, so that the last place is given away once.
            $event = Event::query()->whereKey($event->id)->lockForUpdate()->sole();

            if (! self::isOpen($event)) {
                throw ValidationException::withMessages(['part_of_day' => __('planning.signup_closed')]);
            }

            $others = $event->attendees()
                ->where('production_member_id', '!=', $member->id)
                ->where('response', '!=', AttendeeResponse::Cancelled)
                ->count();

            if ($event->helpers_needed !== null && $others >= $event->helpers_needed) {
                throw ValidationException::withMessages(['part_of_day' => trans_choice('planning.signup_full', $event->helpers_needed)]);
            }

            $event->attendees()->updateOrCreate(['production_member_id' => $member->id], [
                'source' => AttendeeSource::Signup,
                'part_of_day' => $part,
                'call_time' => $part->startsAt($event),
                'response' => AttendeeResponse::Coming,
                'responded_at' => now(),
                'cancel_reason' => null,
                'cancellation_handled_at' => null,
            ]);
        });
    }

    /**
     * Someone who is off again in time leaves no cancellation.
     */
    public function withdraw(Event $event, ProductionMember $member): void
    {
        if (! self::isOpen($event)) {
            throw ValidationException::withMessages(['part_of_day' => __('planning.signup_closed')]);
        }

        $event->attendees()
            ->where('production_member_id', $member->id)
            ->where('source', AttendeeSource::Signup)
            ->delete();
    }

    public static function isOpen(Event $event): bool
    {
        return ! $event->hasStarted()
            && ($event->signup_deadline === null || LocalClock::today() <= $event->signup_deadline);
    }
}
