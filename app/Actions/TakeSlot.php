<?php

namespace App\Actions;

use App\Enums\AttendeeResponse;
use App\Enums\AttendeeSource;
use App\Models\EventSlot;
use App\Models\ProductionMember;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Gives a time of a fitting to someone. Whoever is a moment later finds it
 * taken: the update only reaches a slot that is still free.
 */
class TakeSlot
{
    public function handle(EventSlot $slot, ProductionMember $member, AttendeeResponse $response): void
    {
        try {
            DB::transaction(function () use ($slot, $member, $response): void {
                // The own earlier time comes back when the new one fails.
                EventSlot::query()
                    ->where('event_id', $slot->event_id)
                    ->where('production_member_id', $member->id)
                    ->whereKeyNot($slot->id)
                    ->update(['production_member_id' => null]);

                $taken = EventSlot::query()
                    ->whereKey($slot->id)
                    ->whereNull('production_member_id')
                    ->update(['production_member_id' => $member->id]);

                if ($taken === 0) {
                    $this->refuse();
                }

                $slot->event->attendees()->updateOrCreate(['production_member_id' => $member->id], [
                    'source' => AttendeeSource::Slot,
                    'call_time' => $slot->start_time,
                    'response' => $response,
                    'responded_at' => $response === AttendeeResponse::None ? null : now(),
                    'cancel_reason' => null,
                    'cancellation_handled_at' => null,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            $this->refuse();
        }
    }

    /**
     * Frees a time, with whoever had it off the list.
     */
    public function release(EventSlot $slot): void
    {
        DB::transaction(function () use ($slot): void {
            $slot = EventSlot::query()->whereKey($slot->id)->lockForUpdate()->sole();
            $slot->event->attendees()
                ->where('production_member_id', $slot->production_member_id)
                ->where('source', AttendeeSource::Slot)
                ->delete();
            $slot->update(['production_member_id' => null]);
        });
    }

    private function refuse(): never
    {
        throw ValidationException::withMessages(['slot' => __('planning.slot_taken')]);
    }
}
