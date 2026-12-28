<?php

namespace App\Http\Controllers\Planning;

use App\Enums\EventKind;
use App\Http\Controllers\Controller;
use App\Models\AvailabilityRound;
use App\Models\CandidateDate;
use App\Models\Production;
use App\Support\Group;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AvailabilityRoundController extends Controller
{
    public function store(Request $request, Production $production): RedirectResponse
    {
        $round = $this->save($request, $production, new AvailabilityRound);

        return to_route('productions.planning.availability', [$production, 'round' => $round->id]);
    }

    public function update(Request $request, Production $production, AvailabilityRound $availabilityRound): RedirectResponse
    {
        $this->save($request, $production, $availabilityRound);

        return back();
    }

    /**
     * Closing keeps everything, so a round can be opened again.
     */
    public function close(Request $request, Production $production, AvailabilityRound $availabilityRound): RedirectResponse
    {
        $data = $request->validate(['closed' => ['required', 'boolean']]);
        $availabilityRound->update(['closed_at' => $data['closed'] ? now() : null]);

        return back();
    }

    public function destroy(Production $production, AvailabilityRound $availabilityRound): RedirectResponse
    {
        $availabilityRound->delete();

        return to_route('productions.planning.availability', $production);
    }

    public function storeDates(Request $request, Production $production, AvailabilityRound $availabilityRound): RedirectResponse
    {
        $data = $request->validate([
            'dates' => ['required', 'array', 'max:100'],
            'dates.*.date' => ['required', 'date_format:Y-m-d'],
            'dates.*.start_time' => ['required', 'date_format:H:i'],
            'dates.*.end_time' => ['required', 'date_format:H:i', 'after:dates.*.start_time'],
            'dates.*.kind' => ['nullable', Rule::enum(EventKind::class)],
        ]);

        DB::transaction(function () use ($availabilityRound, $data): void {
            $known = $availabilityRound->dates()->get()->map(fn (CandidateDate $date) => "{$date->date} {$date->start_time}")->all();

            foreach ($data['dates'] as $row) {
                $key = "{$row['date']} {$row['start_time']}";

                if (! in_array($key, $known, true)) {
                    $availabilityRound->dates()->create($row);
                    $known[] = $key;
                }
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('planning.dates_added')]);

        return back();
    }

    public function destroyDate(Production $production, AvailabilityRound $availabilityRound, CandidateDate $date): RedirectResponse
    {
        $date->delete();

        return back();
    }

    private function save(Request $request, Production $production, AvailabilityRound $round): AvailabilityRound
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'deadline' => ['required', 'date_format:Y-m-d'],
            'is_for_casting' => ['boolean'],
            'groups' => ['required', 'array'],
            'groups.*' => ['string', 'distinct', Rule::in(array_column(Group::options($production), 'key'))],
        ]);

        DB::transaction(function () use ($production, $round, $data): void {
            $round->fill(['title' => $data['title'], 'deadline' => $data['deadline'], 'is_for_casting' => (bool) ($data['is_for_casting'] ?? false)]);
            $production->availabilityRounds()->save($round);
            $round->setGroups($data['groups']);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('planning.round_saved')]);

        return $round;
    }
}
