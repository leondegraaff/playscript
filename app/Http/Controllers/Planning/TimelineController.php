<?php

namespace App\Http\Controllers\Planning;

use App\Enums\Department;
use App\Enums\EventKind;
use App\Enums\ProgressSource;
use App\Http\Controllers\Controller;
use App\Models\Milestone;
use App\Models\Production;
use App\Models\TimelinePeriod;
use App\Support\LocalClock;
use App\Support\TimelineProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TimelineController extends Controller
{
    public function index(Production $production): Response
    {
        $progress = new TimelineProgress($production);

        return Inertia::render('productions/planning/timeline', [
            'today' => LocalClock::today(),
            'periods' => $production->timelinePeriods->map(fn (TimelinePeriod $period) => [
                ...$period->only('id', 'name', 'subtitle', 'start_date', 'end_date', 'manual_done', 'manual_total', 'manual_unit'),
                'progress_source' => $period->progress_source->value,
                'department' => $period->department?->value,
                'event_kinds' => $period->event_kinds ?? [],
                'progress' => $progress->of($period),
            ]),
            'milestones' => $production->milestones->map(fn (Milestone $milestone) => $milestone->only('id', 'name', 'date')),
        ]);
    }

    public function storePeriod(Request $request, Production $production): RedirectResponse
    {
        $data = $this->period($request);

        DB::transaction(function () use ($production, $data): void {
            $production->lock();
            $production->timelinePeriods()->create([...$data, 'position' => (int) $production->timelinePeriods()->max('position') + 1]);
        });

        return back();
    }

    public function updatePeriod(Request $request, Production $production, TimelinePeriod $timelinePeriod): RedirectResponse
    {
        $timelinePeriod->update($this->period($request));

        return back();
    }

    public function movePeriod(Request $request, Production $production, TimelinePeriod $timelinePeriod): RedirectResponse
    {
        $data = $request->validate(['by' => ['required', Rule::in([-1, 1])]]);

        DB::transaction(function () use ($production, $timelinePeriod, $data): void {
            $production->lock();
            $ids = $production->timelinePeriods()->pluck('id')->all();
            $from = (int) array_search($timelinePeriod->id, $ids, true);
            array_splice($ids, max(0, $from + (int) $data['by']), 0, array_splice($ids, $from, 1));

            foreach ($ids as $position => $id) {
                TimelinePeriod::query()->whereKey($id)->update(['position' => $position + 1]);
            }
        });

        return back();
    }

    public function destroyPeriod(Production $production, TimelinePeriod $timelinePeriod): RedirectResponse
    {
        $timelinePeriod->delete();

        return back();
    }

    public function storeMilestone(Request $request, Production $production): RedirectResponse
    {
        $production->milestones()->create($this->milestone($request));

        return back();
    }

    public function updateMilestone(Request $request, Production $production, Milestone $milestone): RedirectResponse
    {
        $milestone->update($this->milestone($request));

        return back();
    }

    public function destroyMilestone(Production $production, Milestone $milestone): RedirectResponse
    {
        $milestone->delete();

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function period(Request $request): array
    {
        $isManual = $request->input('progress_source') === ProgressSource::Manual->value;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'progress_source' => ['required', Rule::enum(ProgressSource::class)],
            'department' => ['exclude_unless:progress_source,'.ProgressSource::DepartmentWork->value, 'required', Rule::enum(Department::class)],
            ...$isManual ? [
                'manual_done' => ['required', 'integer', 'min:0', 'lte:manual_total'],
                'manual_total' => ['required', 'integer', 'min:1', 'max:9999'],
                'manual_unit' => ['nullable', 'string', 'max:40'],
            ] : [],
            'event_kinds' => ['array'],
            'event_kinds.*' => ['distinct', Rule::enum(EventKind::class)],
        ]);

        return ['subtitle' => null, 'department' => null, 'manual_done' => null, 'manual_total' => null, 'manual_unit' => null, 'event_kinds' => [], ...$data];
    }

    /**
     * @return array<string, mixed>
     */
    private function milestone(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);
    }
}
