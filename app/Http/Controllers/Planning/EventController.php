<?php

namespace App\Http\Controllers\Planning;

use App\Actions\AnnounceEvents;
use App\Actions\SaveEvent;
use App\Actions\TrackEventChanges;
use App\Enums\Department;
use App\Enums\EventKind;
use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Planning\EventRequest;
use App\Models\Event;
use App\Models\EventGroup;
use App\Models\EventMoment;
use App\Models\EventScene;
use App\Models\EventTask;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\AvailabilityMatrix;
use App\Support\BuildDayWork;
use App\Support\EventList;
use App\Support\Group;
use App\Support\GroupResolver;
use App\Support\PlanningMembers;
use App\Support\RehearsalPlanner;
use App\Support\ScenePick;
use App\Support\ScheduleMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    /**
     * Every event for the director and the heads; others get their own list.
     */
    public function index(Production $production, MyScheduleController $own): Response
    {
        $viewer = $this->member($production);

        if (! $viewer->canOverseePlanning()) {
            return $own->index($production);
        }

        $people = PlanningMembers::of($production);
        $options = Group::options($production);

        $events = EventList::seenBy($production, $viewer);

        return Inertia::render('productions/planning/schedule', [
            'message' => ScheduleMessage::schedule($production, $events),
            'events' => $events->map(fn (Event $event) => EventList::row($event, $viewer, $people, $options)),
            'groups' => $options,
        ]);
    }

    public function create(Request $request, Production $production): Response
    {
        return $this->form($request, $production, null);
    }

    public function store(EventRequest $request, Production $production, SaveEvent $save): RedirectResponse
    {
        $data = $request->eventData();
        $event = new Event($data['event']);
        abort_unless($this->member($production)->canPlanEvent($event->kind, $event->department), 403);

        $save->handle($production, $event, $data, $request->boolean('publish'));
        $this->announce($production, collect([$event])->filter(fn (Event $event) => $event->isPublished()));

        return $this->saved($production, $request->boolean('publish'));
    }

    public function edit(Request $request, Production $production, Event $event): Response
    {
        Gate::authorize('update', $event);

        return $this->form($request, $production, $event);
    }

    public function update(EventRequest $request, Production $production, Event $event, SaveEvent $save): RedirectResponse
    {
        Gate::authorize('update', $event);
        $data = $request->eventData();
        abort_unless($this->member($production)->canPlanEvent($event->kind, (new Event($data['event']))->department), 403);
        $wasDraft = ! $event->isPublished();
        $save->handle($production, $event, $data, $request->boolean('publish'));
        $this->announce($production, collect([$event])->filter(fn (Event $event) => $wasDraft && $event->isPublished()));

        return $this->saved($production, $request->boolean('publish'));
    }

    /**
     * One draft, or a series at once.
     */
    public function publish(Request $request, Production $production): RedirectResponse
    {
        $data = $request->validate(['events' => ['required', 'array'], 'events.*' => ['integer', 'distinct']]);
        $events = $production->events()->whereKey($data['events'])->get();
        abort_unless($events->count() === count($data['events']), 404);
        $events->each(fn (Event $event) => Gate::authorize('update', $event));

        $drafts = $events->reject(fn (Event $event) => $event->isPublished())->toBase();

        DB::transaction(fn () => $drafts->each(fn (Event $event) => $event->update(['status' => EventStatus::Published, 'published_at' => now()])));
        $this->announce($production, $drafts);

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('planning.events_published', $events->count())]);

        return back();
    }

    public function destroy(Production $production, Event $event, TrackEventChanges $changes): RedirectResponse
    {
        Gate::authorize('update', $event);
        DB::transaction(fn () => $changes->during($event, fn () => $event->delete()));

        return to_route('productions.planning.schedule', $production);
    }

    private function form(Request $request, Production $production, ?Event $event): Response
    {
        $viewer = $this->member($production);
        $groups = new GroupResolver($production);
        $people = new PlanningMembers($production, $groups);
        $input = $request->validate([
            'kind' => ['nullable', Rule::enum(EventKind::class)],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'scenes' => ['nullable', 'string', 'max:2000'],
        ]);
        $picks = $request->has('scenes')
            ? ScenePick::parse($input['scenes'] ?? null)
            : array_values($event?->scenes->map(fn (EventScene $row) => $row->pick())->all() ?? []);
        $planner = $viewer->canPlan() ? RehearsalPlanner::of($production, $groups) : null;

        $date = $input['date'] ?? $event?->date;
        $start = $input['start_time'] ?? $event->start_time ?? '00:00';
        $end = $input['end_time'] ?? $event->end_time ?? '23:59';

        return Inertia::render('productions/planning/event-form', [
            'event' => $event === null ? null : [
                ...$event->only('id', 'title', 'date', 'start_time', 'end_time', 'location', 'address', 'contact_name', 'contact_phone', 'message', 'helpers_needed', 'signup_deadline', 'slot_minutes', 'bring_along'),
                'department' => $event->department?->value,
                'slot_assignment' => $event->slot_assignment?->value,
                'tasks' => $event->tasks->map(fn (EventTask $task) => [
                    'title' => $task->title,
                    'work' => $task->workable_type === null || $task->workable === null ? null : "{$task->workable_type}:{$task->workable_id}",
                ]),
                'kind' => $event->kind->value,
                'status' => $event->status->value,
                'groups' => $event->groups->map(fn (EventGroup $row) => ['key' => $row->group()->key(), 'call_time' => $row->call_time, 'note' => $row->note]),
                'moments' => $event->moments->map(fn (EventMoment $moment) => $moment->only('time', 'title', 'note')),
            ],
            // The date and time picked before the form opened.
            'moment' => [
                ...$input,
                'scenes' => array_map(fn (ScenePick $pick) => [
                    'scene_id' => $pick->sceneId,
                    'scene_part_id' => $pick->partId,
                    'generation_id' => $pick->generationId,
                    'start_time' => $pick->startTime ?? $start,
                ], $picks),
            ],
            'scenes' => fn () => $planner?->scenes() ?? [],
            'evening' => fn () => $planner?->evening($date ?? '', $start, $end, $picks),
            'kinds' => array_values(array_filter(
                EventKind::cases(),
                fn (EventKind $kind) => $viewer->canPlanEvent($kind, $viewer->headOf()[0] ?? null),
            )),
            // What this member may plan a build day or fitting for.
            'departments' => array_column($viewer->canPlan() ? Department::cases() : $viewer->headOf(), 'value'),
            'groups' => Group::options($production),
            'work' => BuildDayWork::options($production),
            // Who can come at the date and time in the form.
            'people' => function () use ($production, $groups, $people, $viewer, $date, $start, $end): array {
                $matrix = new AvailabilityMatrix($production, $groups);

                return array_values($groups->everyone()->map(fn (ProductionMember $member) => [
                    ...$people->toArray($member),
                    'answer' => $date !== null && $viewer->canSeeAnswersOf($member)
                        ? $matrix->on($member->id, $date, $start, $end)->toArray()
                        : null,
                ])->all());
            },
        ]);
    }

    /**
     * @param  Collection<int, Event>  $events
     */
    private function announce(Production $production, Collection $events): void
    {
        app(AnnounceEvents::class)->handle($production, $events, request()->user());
    }

    private function saved(Production $production, bool $published): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __($published ? 'planning.event_published' : 'planning.event_saved')]);

        return to_route('productions.planning.schedule', $production);
    }

    private function member(Production $production): ProductionMember
    {
        return $production->memberFor(request()->user()) ?? abort(404);
    }
}
