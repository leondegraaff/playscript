<?php

namespace App\Http\Controllers;

use App\Actions\ReleaseMakeup;
use App\Enums\Department;
use App\Models\Event;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\MakeupPlanner;
use App\Support\MakeupTimes;
use App\Support\ShowDays;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The order in the make-up room before an evening.
 */
class MakeupController extends Controller
{
    public function index(Request $request, Production $production): Response
    {
        $member = $production->memberFor($request->user()) ?? abort(404);
        $days = ShowDays::withMakeup($production, $member);
        $event = ShowDays::pick($days, $request->integer('event') ?: null);

        return Inertia::render('productions/departments/makeup', [
            'days' => ShowDays::options($days),
            'plan' => $event === null ? null : $this->plan($production, $event, $member),
        ]);
    }

    public function update(Request $request, Production $production, Event $event): RedirectResponse
    {
        $data = $request->validate([
            'start_time' => ['sometimes', 'required', 'date_format:H:i'],
            'chairs' => ['sometimes', 'required', 'integer', 'min:1', 'max:10'],
            'min_margin_minutes' => ['sometimes', 'required', 'integer', 'min:0', 'max:240'],
        ]);

        return $this->change($production, $event, function (MakeupPlanner $planner) use ($data): void {
            $isAdjusted = $planner->isAdjusted();
            $planner->plan->fill($data);

            if ($isAdjusted) {
                $planner->useChairs($planner->plan->chairs);
                $planner->save();
            } else {
                // Still a proposal, now with these.
                $planner->plan->save();
            }
        });
    }

    /**
     * To another place, with another duration, or done.
     */
    public function updateSlot(Request $request, Production $production, Event $event, int $member): RedirectResponse
    {
        $data = $request->validate([
            'chair' => ['required_with:position', 'integer', 'min:1'],
            'position' => ['required_with:chair', 'integer', 'min:0'],
            'duration_minutes' => ['sometimes', 'required', 'integer', 'min:1', 'max:240'],
            'is_done' => ['sometimes', 'boolean'],
        ]);

        return $this->change($production, $event, function (MakeupPlanner $planner) use ($member, $data): void {
            $slot = $planner->slotOf($member) ?? abort(404);

            if (isset($data['duration_minutes'])) {
                $slot->duration_minutes = (int) $data['duration_minutes'];
            }

            if (isset($data['is_done'])) {
                $slot->done_at = $data['is_done'] ? $slot->done_at ?? now() : null;
            }

            if (isset($data['chair'], $data['position'])) {
                $planner->move($member, min((int) $data['chair'], $planner->plan->chairs), (int) $data['position']);
            }

            $planner->save();
        });
    }

    public function propose(Production $production, Event $event): RedirectResponse
    {
        return $this->change($production, $event, function (MakeupPlanner $planner): void {
            $told = collect($planner->slots)->pluck('told_time', 'production_member_id');
            $planner->plan->slots()->delete();
            $planner->propose();

            // What the players see is not a proposal.
            if ($planner->plan->released_at !== null) {
                foreach ($planner->slots as $slot) {
                    $slot->told_time = $told[$slot->production_member_id] ?? null;
                }

                $planner->save();
            }
        });
    }

    public function release(Request $request, Production $production, Event $event, ReleaseMakeup $release): RedirectResponse
    {
        return $this->change($production, $event, fn (MakeupPlanner $planner) => $release->handle($production, $planner, $request->user()));
    }

    /**
     * @param  Closure(MakeupPlanner): void  $change
     */
    private function change(Production $production, Event $event, Closure $change): RedirectResponse
    {
        abort_unless($event->canBeClocked(), 404);

        DB::transaction(function () use ($production, $event, $change): void {
            $production->lock();
            $change(new MakeupPlanner($production, $event));
            ReleaseMakeup::changed($event);
        });

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function plan(Production $production, Event $event, ProductionMember $member): array
    {
        $planner = new MakeupPlanner($production, $event);
        $times = new MakeupTimes($production, $planner);
        $common = [
            'event_id' => $event->id,
            'date' => $event->date,
            'curtain' => $event->start_time,
            'own_member_id' => $member->id,
            'rows' => $times->rows,
        ];

        // A player has no use for the margins of the others.
        return $member->canSeeLooks() ? [
            ...$common,
            ...$planner->plan->only('start_time', 'chairs', 'min_margin_minutes'),
            'is_released' => $planner->plan->released_at !== null,
            'is_adjusted' => $planner->isAdjusted(),
            'last_done' => $times->lastDone,
            'artists' => $production->members()->where('department', Department::Wardrobe)->orderBy('display_name')->pluck('display_name'),
        ] : [
            ...$common,
            'rows' => array_map(fn (array $row) => array_diff_key($row, array_flip(['margin', 'is_tight', 'is_roomy'])), $times->rows),
        ];
    }
}
