<?php

namespace App\Http\Controllers\Planning;

use App\Enums\AttendeeResponse;
use App\Enums\AttendeeSource;
use App\Enums\EventKind;
use App\Enums\EventStatus;
use App\Enums\SlotAssignment;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventAttendee;
use App\Models\EventGroup;
use App\Models\EventMoment;
use App\Models\EventScene;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Notifications\MemberCancelled;
use App\Support\CleanupList;
use App\Support\EventPlaces;
use App\Support\Group;
use App\Support\LocalClock;
use App\Support\PlanningMembers;
use App\Support\ScheduleMessage;
use App\Support\ShowDays;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * What someone is called for, with the own times.
 */
class MyScheduleController extends Controller
{
    public function index(Production $production): Response
    {
        $member = $this->member($production);
        $people = PlanningMembers::of($production);

        $rows = EventAttendee::query()
            ->where('production_member_id', $member->id)
            ->whereHas('event', fn (Builder $query) => $query
                ->where('production_id', $production->id)
                ->where('status', EventStatus::Published)
                ->where('date', '>=', LocalClock::today()))
            ->with(['event.groups', 'event.scenes.scene', 'event.scenes.part', 'event.scenes.generation'])
            ->get()
            ->reject(fn (EventAttendee $row) => LocalClock::hasPassed($row->event->date, $row->event->end_time))
            ->sortBy(fn (EventAttendee $row) => "{$row->event->date} {$row->call_time} {$row->id}")
            ->values();

        return Inertia::render('productions/planning/my-schedule', [
            'calendar' => $member->calendarUrl(),
            'events' => $rows->map(fn (EventAttendee $row) => [
                ...$this->summary($row->event),
                ...$this->own($row),
                'notes' => $row->event->groups
                    ->filter(fn (EventGroup $group) => $group->note !== null && in_array($group->group()->key(), $people->groupsOf($member->id), true))
                    ->pluck('note')
                    ->values(),
            ]),
            'open' => $production->events()
                ->where('status', EventStatus::Published)
                ->where('date', '>=', LocalClock::today())
                ->where(fn (Builder $query) => $query->openTo($member))
                ->whereDoesntHave('attendees', fn (Builder $query) => $query->where('production_member_id', $member->id))
                ->with(['groups', 'slots', 'tasks', 'attendees.member'])
                ->get()
                ->each->setRelation('production', $production)
                ->filter(fn (Event $event) => $this->hasRoom($event, $member))
                ->map(fn (Event $event) => $this->summary($event))
                ->values(),
        ]);
    }

    private function hasRoom(Event $event, ProductionMember $member): bool
    {
        return $event->kind === EventKind::BuildDay
            ? EventPlaces::signup($event, $member)['can_sign_up'] ?? false
            : ($event->slot_assignment === SlotAssignment::Self
                && ! $event->hasStarted()
                && $event->slots->contains('production_member_id', null));
    }

    public function show(Production $production, Event $event): Response
    {
        Gate::authorize('view', $event);

        $viewer = $this->member($production);
        $people = PlanningMembers::of($production);
        $labels = array_column(Group::options($production), 'label', 'key');
        $event->load(['groups', 'scenes.scene', 'scenes.part', 'scenes.generation', 'moments', 'attendees.member', 'tasks']);
        $event->setRelation('production', $production);
        $own = $event->attendees->firstWhere('production_member_id', $viewer->id);
        [$cancelled, $expected] = $event->attendees->partition(fn (EventAttendee $row) => $row->hasCancelled());

        return Inertia::render('productions/planning/event', [
            'event' => [
                ...$this->summary($event),
                ...$event->only('address', 'contact_name', 'contact_phone', 'message'),
                'status' => $event->status->value,
                'can_clock' => Gate::allows('clock', $event),
                'has_makeup' => ShowDays::withMakeup($production, $viewer)->contains($event),
                'has_cleanup' => CleanupList::isShared($event),
                'can_edit' => $viewer->canPlanEvent($event->kind, $event->department),
                'scenes' => $event->scenes->map(fn (EventScene $row) => [
                    ...$row->only('id', 'start_time'),
                    'label' => $row->label(),
                    'title' => $row->scene->title,
                ]),
                'groups' => $event->groups->map(fn (EventGroup $row) => [
                    'id' => $row->id,
                    'label' => $labels[$row->group()->key()] ?? null,
                    'call_time' => $row->call_time ?? $event->start_time,
                    'note' => $row->note,
                ])->whereNotNull('label')->values(),
                'moments' => $event->moments->map(fn (EventMoment $moment) => $moment->only('id', 'time', 'title', 'note')),
            ],
            // Text for the group chat, for whoever plans.
            'share' => $viewer->canOverseePlanning() ? ScheduleMessage::event($event) : null,
            'own' => $own === null ? null : $this->own($own),
            'signup' => EventPlaces::signup($event, $viewer),
            'fitting' => EventPlaces::slots($event, $viewer),
            'expected' => ($event->kind->isOpenToSignup() ? collect() : $expected)->map(fn (EventAttendee $row) => [...$people->toArray($row->member), 'call_time' => $row->call_time])->values(),
            // Others only see that someone is not on the list.
            'cancelled' => $cancelled
                ->filter(fn (EventAttendee $row) => $viewer->canOverseePlanning() && $viewer->canSeeAnswersOf($row->member))
                ->map(fn (EventAttendee $row) => ['id' => $row->id, 'name' => $row->member->display_name])
                ->values(),
        ]);
    }

    /**
     * 'I will come' or a cancellation, until the event starts.
     */
    public function respond(Request $request, Production $production, Event $event): RedirectResponse
    {
        Gate::authorize('view', $event);

        $row = $event->attendees()->where('production_member_id', $this->member($production)->id)->firstOrFail();
        abort_unless($event->isPublished(), 404);

        $data = $request->validate([
            'response' => ['required', Rule::enum(AttendeeResponse::class)->except(AttendeeResponse::None)],
            'reason' => ['nullable', 'required_if:response,cancelled', 'string', 'max:255'],
        ]);

        if ($event->hasStarted()) {
            throw ValidationException::withMessages(['response' => __('planning.event_started')]);
        }

        $response = AttendeeResponse::from($data['response']);

        // A place that was given up may be someone else's by now.
        if ($response === AttendeeResponse::Coming && $row->hasCancelled() && $event->kind->isOpenToSignup()) {
            throw ValidationException::withMessages(['response' => __('planning.place_given_up')]);
        }

        if ($response === AttendeeResponse::Cancelled) {
            $event->slots()->where('production_member_id', $row->production_member_id)->update(['production_member_id' => null]);
        }

        $isNew = ! $row->hasCancelled() && $response === AttendeeResponse::Cancelled;
        $row->update([
            'response' => $response,
            'responded_at' => now(),
            'cancel_reason' => $response === AttendeeResponse::Cancelled ? $data['reason'] : null,
            'cancellation_handled_at' => null,
        ]);

        if ($isNew) {
            $this->tellPlanners($production, $row);
        }

        return back();
    }

    private function tellPlanners(Production $production, EventAttendee $row): void
    {
        $production->members()->with('user')->get()
            ->filter(fn (ProductionMember $member) => $member->id !== $row->production_member_id && $member->canHandleCancellationsOf($row->member))
            ->each(fn (ProductionMember $member) => (new MemberCancelled($member, $row))->send());
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Event $event): array
    {
        return [
            ...$event->only('id', 'date', 'start_time', 'end_time', 'location'),
            'kind' => $event->kind->value,
            'label' => $event->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function own(EventAttendee $row): array
    {
        return [
            'call_time' => $row->call_time,
            'response' => $row->response->value,
            'reason' => $row->cancel_reason,
            'can_come' => ! $row->event->kind->isOpenToSignup(),
            'part' => match ($row->source) {
                AttendeeSource::Signup => $row->part_of_day?->label($row->event),
                AttendeeSource::Slot => __('planning.slot_of', ['minutes' => $row->event->slot_minutes]),
                default => null,
            },
            'can_respond' => $row->event->isPublished() && ! $row->event->hasStarted(),
        ];
    }

    private function member(Production $production): ProductionMember
    {
        return $production->memberFor(request()->user()) ?? abort(404);
    }
}
