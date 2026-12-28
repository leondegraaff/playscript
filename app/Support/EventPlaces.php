<?php

namespace App\Support;

use App\Actions\SignUp;
use App\Contracts\Workable;
use App\Enums\AttendeeSource;
use App\Enums\DayPart;
use App\Enums\EventKind;
use App\Enums\SlotAssignment;
use App\Models\Event;
use App\Models\EventAttendee;
use App\Models\EventSlot;
use App\Models\EventTask;
use App\Models\ProductionMember;

/**
 * The places of a build day or fitting, as one member may see them. Of others
 * only the name.
 */
class EventPlaces
{
    /**
     * @return array<string, mixed>|null
     */
    public static function signup(Event $event, ProductionMember $viewer): ?array
    {
        if ($event->kind !== EventKind::BuildDay) {
            return null;
        }

        $helpers = $event->attendees->reject(fn (EventAttendee $row) => $row->hasCancelled());
        $own = $helpers->firstWhere('production_member_id', $viewer->id);
        $isOpen = $event->isPublished() && SignUp::isOpen($event);

        return [
            'needed' => $event->helpers_needed,
            'deadline' => $event->signup_deadline,
            'tasks' => $event->tasks->loadMissing('workable')->map(fn (EventTask $task) => [
                ...$task->only('id', 'title'),
                'url' => $task->workable instanceof Workable ? WorkLink::url($event->production, $task->workable, $viewer) : null,
            ])->values(),
            'helpers' => $helpers->map(fn (EventAttendee $row) => [
                'id' => $row->id,
                'name' => $row->member->display_name,
                'part' => $row->part_of_day?->label($event),
            ])->values(),
            'parts' => array_map(fn (DayPart $part) => ['key' => $part->value, 'label' => $part->label($event)], DayPart::cases()),
            'own_part' => $own?->part_of_day?->value,
            'can_sign_up' => $isOpen
                && Invitees::of($event)->contains('id', $viewer->id)
                && ($own !== null || $event->helpers_needed === null || $helpers->count() < $event->helpers_needed),
            'can_withdraw' => $isOpen && $own?->source === AttendeeSource::Signup,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function slots(Event $event, ProductionMember $viewer): ?array
    {
        if ($event->kind !== EventKind::Fitting) {
            return null;
        }

        $slots = $event->slots()->with('member')->get();
        $canAssign = $viewer->canPlanEvent($event->kind, $event->department);
        $invitees = Invitees::of($event);

        return [
            'minutes' => $event->slot_minutes,
            'bring_along' => $event->bring_along,
            'can_choose' => $event->slot_assignment === SlotAssignment::Self
                && $event->isPublished()
                && ! $event->hasStarted()
                && $invitees->contains('id', $viewer->id),
            'can_assign' => $canAssign,
            'slots' => $slots->map(fn (EventSlot $slot) => [
                'id' => $slot->id,
                'start_time' => $slot->start_time,
                'name' => $slot->member?->display_name,
                'is_own' => $slot->production_member_id === $viewer->id,
            ]),
            'waiting' => $canAssign
                ? $invitees->whereNotIn('id', $slots->pluck('production_member_id'))->map(fn (ProductionMember $member) => [
                    'id' => $member->id,
                    'name' => $member->display_name,
                ])->values()
                : [],
        ];
    }
}
