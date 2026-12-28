<?php

namespace App\Http\Controllers\Planning;

use App\Actions\SignUp;
use App\Actions\TakeSlot;
use App\Actions\TrackEventChanges;
use App\Enums\AttendeeResponse;
use App\Enums\DayPart;
use App\Enums\EventKind;
use App\Enums\SlotAssignment;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventSlot;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\Invitees;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Build days and fittings: people take a place themselves.
 */
class SignupController extends Controller
{
    public function store(Request $request, Production $production, Event $event, SignUp $signUp): RedirectResponse
    {
        $member = $this->invited($production, $event, EventKind::BuildDay);
        $data = $request->validate(['part_of_day' => ['required', Rule::enum(DayPart::class)]]);
        $signUp->handle($event, $member, DayPart::from($data['part_of_day']));

        return back();
    }

    public function destroy(Production $production, Event $event, SignUp $signUp): RedirectResponse
    {
        Gate::authorize('view', $event);
        $signUp->withdraw($event, $this->member($production));

        return back();
    }

    /**
     * Someone for themselves, or whoever plans it for anyone who is asked.
     */
    public function takeSlot(Request $request, Production $production, Event $event, EventSlot $slot, TakeSlot $take, TrackEventChanges $changes): RedirectResponse
    {
        Gate::authorize('view', $event);
        $viewer = $this->member($production);
        $data = $request->validate(['member_id' => ['nullable', 'integer']]);

        if (isset($data['member_id']) && $viewer->canPlanEvent($event->kind, $event->department)) {
            $member = Invitees::of($event)->firstWhere('id', $data['member_id'])
                ?? throw ValidationException::withMessages(['slot' => __('planning.not_invited')]);
            $changes->during($event, fn () => $take->handle($slot, $member, AttendeeResponse::None));

            return back();
        }

        abort_if(isset($data['member_id']) || $event->slot_assignment !== SlotAssignment::Self, 403);
        $this->invited($production, $event, EventKind::Fitting);
        $this->ensureNotStarted($event);
        $take->handle($slot, $viewer, AttendeeResponse::Coming);

        return back();
    }

    public function releaseSlot(Production $production, Event $event, EventSlot $slot, TakeSlot $take, TrackEventChanges $changes): RedirectResponse
    {
        Gate::authorize('view', $event);
        $viewer = $this->member($production);

        if ($viewer->canPlanEvent($event->kind, $event->department)) {
            $changes->during($event, fn () => $take->release($slot));

            return back();
        }

        abort_unless($slot->production_member_id === $viewer->id && $event->slot_assignment === SlotAssignment::Self, 403);
        $this->ensureNotStarted($event);
        $take->release($slot);

        return back();
    }

    private function invited(Production $production, Event $event, EventKind $kind): ProductionMember
    {
        Gate::authorize('view', $event);
        abort_unless($event->kind === $kind && $event->isPublished(), 404);

        $member = $this->member($production);
        abort_unless(Invitees::of($event)->contains('id', $member->id), 403);

        return $member;
    }

    private function ensureNotStarted(Event $event): void
    {
        if ($event->hasStarted()) {
            throw ValidationException::withMessages(['slot' => __('planning.event_started')]);
        }
    }

    private function member(Production $production): ProductionMember
    {
        return $production->memberFor(request()->user()) ?? abort(404);
    }
}
