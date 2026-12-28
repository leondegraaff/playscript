<?php

namespace App\Http\Controllers\Planning;

use App\Enums\AvailabilityStatus;
use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\Availability;
use App\Models\AvailabilityRound;
use App\Models\CandidateDate;
use App\Models\Event;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\AvailabilityMatrix;
use App\Support\EventList;
use App\Support\Group;
use App\Support\GroupResolver;
use App\Support\LocalClock;
use App\Support\PlanningMembers;
use App\Support\RehearsalPlanner;
use App\Support\SceneCast;
use App\Support\ScenePick;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AvailabilityController extends Controller
{
    /**
     * The overview: people in rows, dates in columns.
     */
    public function index(Request $request, Production $production): Response
    {
        $viewer = $this->member($production);
        $groups = new GroupResolver($production);
        $people = new PlanningMembers($production, $groups);
        $matrix = new AvailabilityMatrix($production, $groups);

        $round = $matrix->rounds->firstWhere('id', $request->integer('round'))
            ?? $matrix->rounds->whereNull('closed_at')->last()
            ?? $matrix->rounds->last();

        $planner = fn () => once(fn () => new RehearsalPlanner($groups, $matrix, new SceneCast($production)));
        $events = EventList::seenBy($production, $viewer);
        $members = $round === null ? collect() : PlanningMembers::seenBy($viewer, $matrix->membersOf($round));

        return Inertia::render('productions/planning/availability', [
            'rounds' => $matrix->rounds->map->only('id', 'title')->values(),
            'round' => $round === null ? null : [
                'id' => $round->id,
                'title' => $round->title,
                'deadline' => $round->deadline,
                'is_closed' => $round->closed_at !== null,
                'is_for_casting' => $round->is_for_casting,
                'groups' => $round->groups->map(fn ($row) => $row->group()->key())->values(),
                'dates' => $round->dates->map(fn (CandidateDate $date) => [
                    ...$date->only('id', 'date', 'start_time', 'end_time'),
                    'kind' => $date->kind?->value,
                    'planned' => $events
                        ->filter(fn (Event $event) => $date->overlaps($event->date, $event->start_time, $event->end_time))
                        ->map(fn (Event $event) => $event->label())
                        ->values(),
                ])->values(),
            ],
            'members' => $members->map(fn (ProductionMember $member) => [
                ...$people->toArray($member),
                'has_confirmed' => $round?->confirmations->contains('production_member_id', $member->id) ?? false,
                'answers' => (object) $round?->dates
                    ->mapWithKeys(fn (CandidateDate $date) => [$date->id => $matrix->answer($member->id, $date)->toArray()])
                    ->all(),
            ])->values(),
            'groups' => Group::options($production),
            'plan' => function () use ($request, $viewer, $round, $planner): ?array {
                $date = $round?->dates->firstWhere('id', $request->integer('date'));

                return $date === null || ! $viewer->canPlan()
                    ? null
                    : $planner()->date($date, ScenePick::parse($request->string('scenes')->value()));
            },
            'coverage' => fn () => $viewer->canPlan() ? $planner()->coverage($events) : null,
        ]);
    }

    /**
     * The own list, made for a phone.
     */
    public function mine(Production $production): Response
    {
        $member = $this->member($production);
        $matrix = AvailabilityMatrix::of($production);
        $today = LocalClock::today();

        return Inertia::render('productions/planning/my-availability', [
            'rounds' => $matrix->rounds
                ->filter(fn (AvailabilityRound $round) => $round->closed_at === null && $matrix->isAsked($member->id, $round))
                ->map(function (AvailabilityRound $round) use ($matrix, $member, $today): array {
                    $dates = $round->dates->filter(fn (CandidateDate $date) => $date->date >= $today);

                    return [
                        ...$round->only('id', 'title', 'deadline', 'is_for_casting'),
                        'is_confirmed' => $round->confirmations->contains('production_member_id', $member->id)
                            && $dates->every(fn (CandidateDate $date) => $matrix->hasAnswered($member->id, $date)),
                        'dates' => $dates->map(fn (CandidateDate $date) => [
                            ...$date->only('id', 'date', 'start_time', 'end_time'),
                            'kind' => $date->kind?->value,
                            'is_away' => $matrix->isAway($member->id, $date->date),
                            'answer' => $matrix->filledIn($member->id, $date)->toArray(),
                        ])->values(),
                    ];
                })
                ->values(),
            'absences' => $matrix->absencesOf($member->id)
                ->filter(fn (Absence $absence) => $absence->until_date >= $today)
                ->map->only('id', 'from_date', 'until_date', 'note')
                ->values(),
        ]);
    }

    /**
     * An answer for one date. Yes is what it was without an answer.
     */
    public function answer(Request $request, Production $production, CandidateDate $candidateDate): RedirectResponse
    {
        $member = $this->askedMember($production, $candidateDate->round);

        $data = $request->validate([
            'status' => ['required', Rule::enum(AvailabilityStatus::class)->except(AvailabilityStatus::None)],
            'from_time' => ['nullable', 'date_format:H:i', 'exclude_unless:status,partial'],
            'until_time' => ['nullable', 'date_format:H:i', 'exclude_unless:status,partial'],
        ]);

        $place = ['candidate_date_id' => $candidateDate->id, 'production_member_id' => $member->id];
        $status = AvailabilityStatus::from($data['status']);

        if ($status === AvailabilityStatus::Yes) {
            Availability::query()->where($place)->delete();

            return back();
        }

        $from = $data['from_time'] ?? null;
        $until = $data['until_time'] ?? null;

        if ($status === AvailabilityStatus::Partial) {
            $this->ensurePartOf($candidateDate, $from, $until);
        }

        Availability::query()->updateOrCreate($place, ['status' => $status, 'from_time' => $from, 'until_time' => $until]);

        return back();
    }

    public function confirm(Production $production, AvailabilityRound $availabilityRound): RedirectResponse
    {
        $member = $this->askedMember($production, $availabilityRound);
        $availabilityRound->confirmations()->updateOrCreate(['production_member_id' => $member->id], ['confirmed_at' => now()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('planning.confirmed')]);

        return back();
    }

    public function storeAbsence(Request $request, Production $production): RedirectResponse
    {
        $this->member($production)->absences()->create($request->validate([
            'from_date' => ['required', 'date_format:Y-m-d'],
            'until_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:from_date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]));

        return back();
    }

    public function destroyAbsence(Production $production, int $absence): RedirectResponse
    {
        $this->member($production)->absences()->findOrFail($absence)->delete();

        return back();
    }

    private function member(Production $production): ProductionMember
    {
        return $production->memberFor(request()->user()) ?? abort(404);
    }

    private function askedMember(Production $production, AvailabilityRound $round): ProductionMember
    {
        $member = $this->member($production);
        abort_unless($round->production_id === $production->id, 404);
        abort_unless(AvailabilityMatrix::of($production)->isAsked($member->id, $round), 403);

        if ($round->closed_at !== null) {
            throw ValidationException::withMessages(['status' => __('planning.round_closed')]);
        }

        return $member;
    }

    private function ensurePartOf(CandidateDate $date, ?string $from, ?string $until): void
    {
        $outside = fn (?string $time) => $time !== null && ($time <= $date->start_time || $time >= $date->end_time);

        foreach (['from_time' => $outside($from) || ($from === null && $until === null), 'until_time' => $outside($until) || ($until !== null && $until <= $from)] as $field => $isWrong) {
            if ($isWrong) {
                throw ValidationException::withMessages([$field => __('planning.time_outside', ['start' => $date->start_time, 'end' => $date->end_time])]);
            }
        }
    }
}
