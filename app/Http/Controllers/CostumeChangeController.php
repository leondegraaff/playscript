<?php

namespace App\Http\Controllers;

use App\Models\CostumeChangeNote;
use App\Models\Look;
use App\Models\Production;
use App\Support\CostumeChangeCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CostumeChangeController extends Controller
{
    public function index(Request $request, Production $production): Response|RedirectResponse
    {
        if ($production->memberFor($request->user())?->canSeeLooks() !== true) {
            return to_route('productions.looks.mine', $production);
        }

        $calculator = new CostumeChangeCalculator($production);

        return Inertia::render('productions/departments/costume-changes', [
            'changes' => array_map(CostumeChangeCalculator::toArray(...), $calculator->changes),
            'settings' => $production->only('tight_change_seconds', 'reading_wpm', 'direction_seconds'),
            'measured_on' => $calculator->clock->measuredAt?->timezone((string) config('app.local_timezone'))->toDateString(),
            'members' => $production->memberOptions(),
        ]);
    }

    /**
     * What has to happen at a change, and who helps.
     */
    public function update(Request $request, Production $production): RedirectResponse
    {
        $looks = fn () => Rule::exists(Look::class, 'id')->where('production_id', $production->id);
        $place = $request->validate([
            'from_look_id' => ['required', 'integer', $looks()],
            'to_look_id' => ['required', 'integer', $looks()],
            'to_scene_id' => ['required', 'integer', Rule::exists('scenes', 'id')->where('production_id', $production->id)],
            'to_scene_part_id' => ['nullable', 'integer', Rule::exists('scene_parts', 'id')->where('scene_id', $request->integer('to_scene_id'))],
        ]) + ['to_scene_part_id' => null];
        $data = $request->validate([
            'what' => ['nullable', 'string', 'max:255'],
            'helper_member_id' => ['nullable', 'integer', Rule::exists('production_members', 'id')->where('production_id', $production->id)],
            'helper_location' => ['nullable', 'string', 'max:255'],
            'no_help_needed' => ['boolean'],
        ]);

        // The key has an empty part, so the database cannot guard it.
        DB::transaction(function () use ($production, $place, $data): void {
            $production->lock();
            CostumeChangeNote::query()->updateOrCreate($place, ($data['no_help_needed'] ?? false)
                ? [...$data, 'helper_member_id' => null, 'helper_location' => null]
                : [...$data, 'no_help_needed' => false]);
        });

        return back();
    }

    public function settings(Request $request, Production $production): RedirectResponse
    {
        $production->update($request->validate([
            'tight_change_seconds' => ['sometimes', 'required', 'integer', 'min:0', 'max:3600'],
            'reading_wpm' => ['sometimes', 'required', 'integer', 'min:50', 'max:400'],
            'direction_seconds' => ['sometimes', 'required', 'integer', 'min:0', 'max:120'],
        ]));

        return back();
    }
}
