<?php

namespace App\Http\Controllers\Planning;

use App\Enums\AttendeeResponse;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventAttendee;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\CancellationImpact;
use App\Support\LocalClock;
use App\Support\PlanningMembers;
use App\Support\SceneCast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Cancellations as the director handles them. A head sees those of the own
 * department.
 */
class CancellationController extends Controller
{
    public function index(Request $request, Production $production): Response
    {
        $viewer = $this->member($production);
        $rows = EventAttendee::query()
            ->cancelledFor($viewer)
            ->whereRelation('event', 'date', '>=', LocalClock::today())
            ->orWhere(fn ($query) => $query->cancelledFor($viewer)->whereNull('cancellation_handled_at'))
            ->with(['member.user', 'event.scenes.scene', 'event.scenes.part', 'event.scenes.generation'])
            ->orderByDesc('responded_at')
            ->orderByDesc('id')
            ->get()
            ->sortBy(fn (EventAttendee $row) => $row->cancellation_handled_at !== null)
            ->values();
        $chosen = $rows->firstWhere('id', $request->integer('cancellation')) ?? $rows->first();
        $people = PlanningMembers::of($production);

        return Inertia::render('productions/planning/cancellations', [
            'cancellations' => $rows->map(fn (EventAttendee $row) => $this->row($row, $people)),
            'chosen' => $chosen === null ? null : [
                ...$this->row($chosen, $people),
                'reason' => $chosen->cancel_reason,
                'email' => $chosen->member->user?->email,
                'can_edit' => $viewer->canPlanEvent($chosen->event->kind, $chosen->event->department),
                'earlier' => EventAttendee::query()
                    ->where('production_member_id', $chosen->production_member_id)
                    ->where('response', AttendeeResponse::Cancelled)
                    ->whereKeyNot($chosen->id)
                    ->count(),
                'impact' => (new CancellationImpact(new SceneCast($production)))->of(
                    $chosen->event->setRelation('production', $production)->load(['attendees.member', 'groups']),
                    $chosen,
                ),
            ],
        ]);
    }

    /**
     * 'Leave it' handles a cancellation without touching the event.
     */
    public function update(Request $request, Production $production, EventAttendee $eventAttendee): RedirectResponse
    {
        $data = $request->validate(['handled' => ['required', 'boolean']]);
        $row = EventAttendee::query()->cancelledFor($this->member($production))->findOrFail($eventAttendee->id);
        $row->update(['cancellation_handled_at' => $data['handled'] ? now() : null]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function row(EventAttendee $row, PlanningMembers $people): array
    {
        /** @var Event $event */
        $event = $row->event;

        return [
            'id' => $row->id,
            'member' => $people->toArray($row->member),
            'responded_at' => $row->responded_at?->toIso8601String(),
            'is_open' => $row->cancellation_handled_at === null,
            'event' => [...$event->only('id', 'date', 'start_time'), 'kind' => $event->kind->value, 'label' => $event->label()],
        ];
    }

    private function member(Production $production): ProductionMember
    {
        return $production->memberFor(request()->user()) ?? abort(404);
    }
}
