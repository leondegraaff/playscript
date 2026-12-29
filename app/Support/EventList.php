<?php

namespace App\Support;

use App\Enums\EventKind;
use App\Models\Event;
use App\Models\EventAttendee;
use App\Models\EventGroup;
use App\Models\Production;
use App\Models\ProductionMember;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The events a member may know of, as the schedule shows them.
 */
class EventList
{
    /**
     * @return Collection<int, Event>
     */
    public static function seenBy(Production $production, ProductionMember $viewer): Collection
    {
        return $production->events()
            ->where(fn (Builder $query) => $query->seenBy($viewer))
            ->with(['groups', 'slots', 'attendees.member', 'scenes.scene', 'scenes.part', 'scenes.generation'])
            // A list that is not shared is nobody else's business.
            ->when($viewer->canPlan(), fn (Builder $query) => $query->withCount('cleanupJobs'))
            ->get()
            ->each->setRelation('production', $production);
    }

    /**
     * @param  list<array{key: string, label: string}>  $options
     * @return array<string, mixed>
     */
    public static function row(Event $event, ProductionMember $viewer, PlanningMembers $people, array $options): array
    {
        $labels = array_column($options, 'label', 'key');
        $expected = $event->attendees->reject(fn (EventAttendee $attendee) => $attendee->hasCancelled());

        return [
            'id' => $event->id,
            'kind' => $event->kind->value,
            'label' => $event->label(),
            'date' => $event->date,
            'start_time' => $event->start_time,
            'end_time' => $event->end_time,
            'status' => $event->status->value,
            'groups' => $event->groups->map(fn (EventGroup $row) => $labels[$row->group()->key()] ?? null)->filter()->values()->all(),
            'called' => $expected->count(),
            'cancelled' => $event->attendees
                ->filter(fn (EventAttendee $attendee) => $attendee->hasCancelled()
                    && $attendee->cancellation_handled_at === null
                    && $viewer->canSeeAnswersOf($attendee->member))
                ->count(),
            'first_call' => $expected->min('call_time'),
            'places' => $event->kind->isOpenToSignup() ? [
                'taken' => $expected->count(),
                'total' => $event->kind === EventKind::Fitting ? $event->slots->count() : $event->helpers_needed,
            ] : null,
            'group_keys' => $event->attendees
                ->flatMap(fn (EventAttendee $attendee) => $people->groupsOf($attendee->production_member_id))
                ->merge($event->kind->isOpenToSignup() ? $event->groups->map(fn (EventGroup $row) => $row->group()->key()) : [])
                ->unique()->values()->all(),
            'message' => ScheduleMessage::event($event),
            'cleanup_jobs' => (int) $event->getAttribute('cleanup_jobs_count'),
            'can_edit' => $viewer->canPlanEvent($event->kind, $event->department),
        ];
    }
}
